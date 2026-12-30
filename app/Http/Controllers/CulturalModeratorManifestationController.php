<?php

namespace App\Http\Controllers;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\CulturalModeratorManifestationEventLinkRequest;
use App\Http\Requests\CulturalModeratorManifestationStoreRequest;
use App\Http\Requests\CulturalModeratorManifestationUpdateRequest;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Services\CulturalManifestationDomain\ManifestationCoverBinder;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationPeriodCalculator;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use App\Services\CulturalManifestationDomain\ModeratorManifestationLinkScope;
use App\Services\CulturalManifestationDomain\ModeratorManifestationPeriodGuard;
use App\Support\CalendarCreateDatum;
use App\Support\CulturalModeratorManifestationAccess;
use App\Support\CulturalOrganizerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CulturalModeratorManifestationController extends Controller
{
    public function __construct(
        private readonly ManifestationWriter $writer,
        private readonly ManifestationLifecycle $lifecycle,
        private readonly ManifestationPeriodCalculator $periodCalculator,
        private readonly ManifestationPeriodConsistency $periodConsistency,
        private readonly ManifestationCoverBinder $coverBinder,
    ) {}

    public function index(): View|RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorManifestationAccess::assertActiveModerator($user);

        $available = CulturalOrganizerContext::availableOrganizers($user);
        $active = CulturalOrganizerContext::get($user);

        if ($active === null) {
            return view('cultural-calendar.moderator-manifestations.select-context', [
                'organizers' => $available,
            ]);
        }

        $query = CulturalManifestation::query()
            ->where('organizer_id', $active->id)
            ->withCount('events');

        $status = request()->query('status');
        if (is_string($status) && in_array($status, CulturalManifestation::STATUSES, true)) {
            $query->where('status', $status);
        }

        $manifestations = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $periods = [];
        foreach ($manifestations as $manifestation) {
            $periods[$manifestation->id] = $this->periodCalculator->calculate($manifestation);
        }

        return view('cultural-calendar.moderator-manifestations.index', [
            'manifestations' => $manifestations,
            'periods' => $periods,
            'activeOrganizer' => $active,
            'availableOrganizers' => $available,
            'filterStatus' => is_string($status) && in_array($status, CulturalManifestation::STATUSES, true) ? $status : null,
        ]);
    }

    public function create(Request $request): View
    {
        $user = auth()->user();
        CulturalModeratorManifestationAccess::assertActiveModerator($user);
        $datum = CalendarCreateDatum::accepted($request->query('datum'));
        $active = CulturalOrganizerContext::get($user);

        if ($active === null) {
            return view('cultural-calendar.moderator-manifestations.select-context', [
                'organizers' => CulturalOrganizerContext::availableOrganizers($user),
                'contextReturn' => 'manifestation-create',
                'contextDatum' => $datum,
            ]);
        }

        return view('cultural-calendar.moderator-manifestations.create', [
            'activeOrganizer' => $active,
            'prefillPeriodDate' => $datum,
        ]);
    }

    public function store(CulturalModeratorManifestationStoreRequest $request): RedirectResponse
    {
        $payload = $request->domainPayload();
        $organizerId = (int) $payload['organizer_id'];
        // KK-SEC-002: odbijanje prije prijema fotografije; konačna provjera je u transakciji.
        (new ModeratorManifestationLinkScope($request->user(), $organizerId))
            ->assertCoversEventIds($payload['event_entry_ids']);

        try {
            $manifestation = $this->coverBinder->persist(
                $payload,
                $request->user(),
                $request->file('cover_file'),
                $request->wantsCoverRemoved(),
                null,
                fn (array $payload) => $this->writer->createDraftAsModerator($request->user(), $payload, $organizerId),
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withInput()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $manifestation)
            ->with('status', 'Manifestacija je sačuvana.');
    }

    public function edit(CulturalManifestation $moderator_manifestacija): View
    {
        $user = auth()->user();
        CulturalModeratorManifestationAccess::assertCanAccessManifestation($user, $moderator_manifestacija);

        $moderator_manifestacija->load(['organizer', 'coverMedia']);
        $linkedEventsCount = $moderator_manifestacija->events()->count();
        $period = $this->periodCalculator->calculate($moderator_manifestacija);
        $active = CulturalOrganizerContext::require($user);

        if ($moderator_manifestacija->isPendingApproval()) {
            return view('cultural-calendar.moderator-manifestations.show-readonly', [
                'manifestation' => $moderator_manifestacija,
                'linkedEventsCount' => $linkedEventsCount,
                'period' => $period,
                'activeOrganizer' => $active,
                'mode' => 'pending',
            ]);
        }

        if ($moderator_manifestacija->isCancelled() || $moderator_manifestacija->isArchived()) {
            return view('cultural-calendar.moderator-manifestations.show-readonly', [
                'manifestation' => $moderator_manifestacija,
                'linkedEventsCount' => $linkedEventsCount,
                'period' => $period,
                'activeOrganizer' => $active,
                'mode' => $moderator_manifestacija->isCancelled() ? 'cancelled' : 'archived',
            ]);
        }

        $contentEditable = CulturalModeratorManifestationAccess::canEditContent($user, $moderator_manifestacija);
        $linksEditable = CulturalModeratorManifestationAccess::canMutateLinks($user, $moderator_manifestacija);

        // KK-SEC-002: tuđi nejavni događaji ne stižu do prikaza. Domenske provjere i dalje vide sve veze.
        $organizerId = (int) $moderator_manifestacija->organizer_id;
        $linkedEvents = $moderator_manifestacija->events()
            ->with('organizer')
            ->where(fn ($q) => $q->where('organizer_id', $organizerId)
                ->orWhereIn('status', CulturalEventEntry::PUBLICLY_VISIBLE_STATUSES))
            ->get();
        $visibleIds = $linkedEvents->map(fn (CulturalEventEntry $e) => (int) $e->id)->all();
        $conflicts = $this->periodConsistency->conflicts($moderator_manifestacija);
        $visibleConflicts = array_values(array_filter(
            $conflicts,
            fn (array $conflict) => in_array($conflict['event_entry_id'], $visibleIds, true)
        ));

        return view('cultural-calendar.moderator-manifestations.edit', array_merge(
            $this->formCatalogs($moderator_manifestacija, $organizerId),
            [
                'manifestation' => $moderator_manifestacija,
                'linkedEvents' => $linkedEvents,
                'hiddenLinkedEventsCount' => max(0, $linkedEventsCount - $linkedEvents->count()),
                'period' => $period,
                'periodConflicts' => $visibleConflicts,
                'hasHiddenPeriodConflicts' => count($visibleConflicts) < count($conflicts),
                'periodLocked' => $contentEditable
                    && (new ModeratorManifestationPeriodGuard($organizerId))->protects($moderator_manifestacija),
                'activeOrganizer' => $active,
                'contentEditable' => $contentEditable,
                'linksEditable' => $linksEditable,
                'canSubmit' => $contentEditable,
                'canCancel' => CulturalModeratorManifestationAccess::canCancel($user, $moderator_manifestacija),
            ]
        ));
    }

    public function update(
        CulturalModeratorManifestationUpdateRequest $request,
        CulturalManifestation $moderator_manifestacija,
    ): RedirectResponse {
        CulturalModeratorManifestationAccess::assertCanEditContent($request->user(), $moderator_manifestacija);

        try {
            $this->coverBinder->persist(
                $request->domainPayload(),
                $request->user(),
                $request->file('cover_file'),
                $request->wantsCoverRemoved(),
                $moderator_manifestacija,
                fn (array $payload) => $this->writer->updateContentAsModerator(
                    $moderator_manifestacija,
                    $request->user(),
                    $payload,
                    (int) $moderator_manifestacija->organizer_id
                ),
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withInput()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $moderator_manifestacija)
            ->with('status', 'Manifestacija je sačuvana.');
    }

    public function submit(CulturalManifestation $moderator_manifestacija): RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorManifestationAccess::assertCanSubmit($user, $moderator_manifestacija);

        try {
            $this->lifecycle->submitForApproval($moderator_manifestacija, $user);
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $moderator_manifestacija)
            ->with('status', 'Manifestacija je poslata na odobrenje.');
    }

    public function cancel(CulturalManifestation $moderator_manifestacija): RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorManifestationAccess::assertCanCancel($user, $moderator_manifestacija);

        try {
            $this->lifecycle->cancel($moderator_manifestacija, $user);
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $moderator_manifestacija)
            ->with('status', 'Manifestacija je otkazana.');
    }

    public function linkEvent(
        CulturalModeratorManifestationEventLinkRequest $request,
        CulturalManifestation $moderator_manifestacija,
    ): RedirectResponse {
        $organizerId = CulturalModeratorManifestationAccess::authorizeLinkMutation($request->user(), $moderator_manifestacija);

        try {
            $this->writer->linkEventAsModerator(
                $moderator_manifestacija,
                (int) $request->validated('event_entry_id'),
                $request->user(),
                $organizerId
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $moderator_manifestacija)
            ->with('status', 'Događaj je povezan sa Manifestacijom.');
    }

    public function unlinkEvent(
        CulturalModeratorManifestationEventLinkRequest $request,
        CulturalManifestation $moderator_manifestacija,
    ): RedirectResponse {
        $organizerId = CulturalModeratorManifestationAccess::authorizeLinkMutation($request->user(), $moderator_manifestacija);

        try {
            $this->writer->unlinkEventAsModerator(
                $moderator_manifestacija,
                (int) $request->validated('event_entry_id'),
                $request->user(),
                $organizerId
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $moderator_manifestacija)
            ->with('status', 'Događaj je uklonjen iz Manifestacije.');
    }

    public function moveEvent(
        CulturalModeratorManifestationEventLinkRequest $request,
        CulturalManifestation $moderator_manifestacija,
    ): RedirectResponse {
        $organizerId = CulturalModeratorManifestationAccess::authorizeLinkMutation($request->user(), $moderator_manifestacija);

        try {
            $this->writer->moveEventAsModerator(
                $moderator_manifestacija,
                (int) $request->validated('event_entry_id'),
                $request->user(),
                $organizerId
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()->back()->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-manifestations.edit', $moderator_manifestacija)
            ->with('status', 'Događaj je premješten u ovu Manifestaciju.');
    }

    /**
     * @return array{
     *     linkableEvents: \Illuminate\Support\Collection,
     *     moveCandidates: \Illuminate\Support\Collection
     * }
     */
    private function formCatalogs(CulturalManifestation $manifestation, int $organizerId): array
    {
        $eligible = ManifestationWriter::NEW_LINK_ELIGIBLE_EVENT_STATUSES;

        $linkableEvents = CulturalEventEntry::query()
            ->with('organizer')
            ->where('organizer_id', $organizerId)
            ->whereIn('status', $eligible)
            ->whereNull('manifestation_id')
            ->orderBy('naslov')
            ->orderBy('id')
            ->limit(200)
            ->get();

        $moveCandidates = CulturalEventEntry::query()
            ->with(['organizer', 'manifestation'])
            ->where('organizer_id', $organizerId)
            ->whereIn('status', $eligible)
            ->whereNotNull('manifestation_id')
            ->where('manifestation_id', '!=', $manifestation->id)
            ->whereHas('manifestation', fn ($q) => $q
                ->where('organizer_id', $organizerId)
                ->whereIn('status', ManifestationWriter::MODERATOR_MOVE_SOURCE_STATUSES))
            ->orderBy('naslov')
            ->orderBy('id')
            ->limit(200)
            ->get();

        return [
            'linkableEvents' => $linkableEvents,
            'moveCandidates' => $moveCandidates,
        ];
    }
}
