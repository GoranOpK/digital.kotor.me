<?php

namespace App\Http\Controllers;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\CulturalModeratorEventEntryCancelRequest;
use App\Http\Requests\CulturalModeratorEventEntryStoreRequest;
use App\Http\Requests\CulturalModeratorFeaturedProposalRequest;
use App\Http\Requests\CulturalModeratorOccurrenceGenerateRequest;
use App\Http\Requests\CulturalModeratorEventEntryUpdateRequest;
use App\Models\CulturalCategory;
use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalLocation;
use App\Models\CulturalTag;
use App\Services\CulturalEventDomain\DraftEventEditFormGuard;
use App\Services\CulturalEventDomain\DraftEventEditFormStash;
use App\Services\CulturalEventDomain\DraftEventEditPersister;
use App\Services\CulturalEventDomain\EventCoverBinder;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
use App\Services\CulturalEventDomain\ModeratorEventCreateFormGuard;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CalendarCreateDatum;
use App\Support\CulturalModeratorEventAccess;
use App\Support\CulturalOrganizerContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * TS-010.1 — Moderator Draft Event tok (nije Urednik CRUD / nije TS-010 dashboard).
 */
class CulturalModeratorEventEntryController extends Controller
{
    public function __construct(
        private readonly EventWriter $eventWriter,
        private readonly EventLifecycle $eventLifecycle,
        private readonly EventCoverBinder $coverBinder,
        private readonly OccurrenceWriter $occurrenceWriter,
        private readonly OccurrenceGenerator $occurrenceGenerator,
        private readonly FeaturedProposalService $featuredProposalService,
        private readonly ModeratorEventCreateFormGuard $createFormGuard,
        private readonly DraftEventEditFormGuard $draftEditFormGuard,
        private readonly DraftEventEditFormStash $draftEditFormStash,
        private readonly DraftEventEditPersister $draftEditPersister,
    ) {}

    public function index(): View|RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorEventAccess::assertActiveModerator($user);

        $available = CulturalOrganizerContext::availableOrganizers($user);
        $active = CulturalOrganizerContext::get($user);

        if ($active === null) {
            return view('cultural-calendar.moderator-events.select-context', [
                'organizers' => $available,
            ]);
        }

        $entriesQuery = CulturalEventEntry::query()
            ->where('organizer_id', $active->id);

        $status = request()->query('status');
        if (is_string($status) && in_array($status, CulturalEventEntry::STATUSES, true)) {
            $entriesQuery->where('status', $status);
        }

        $hasActiveProposal = request()->query('has_active_proposal');
        if ($hasActiveProposal === '1' || $hasActiveProposal === 1 || $hasActiveProposal === true) {
            $entriesQuery
                ->where('status', CulturalEventEntry::STATUS_PUBLISHED)
                ->whereHas('changeProposals', function ($q) {
                    $q->active()->whereNotNull('active_for_event_id');
                });
        }

        $entries = $entriesQuery
            ->with(['category', 'occurrences', 'featuredQueueEntry'])
            ->withCount('occurrences')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('cultural-calendar.moderator-events.index', [
            'entries' => $entries,
            'activeOrganizer' => $active,
            'availableOrganizers' => $available,
            'filterStatus' => is_string($status) && in_array($status, CulturalEventEntry::STATUSES, true) ? $status : null,
            'filterHasActiveProposal' => $hasActiveProposal === '1' || $hasActiveProposal === 1 || $hasActiveProposal === true,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorEventAccess::assertActiveModerator($user);
        $datum = CalendarCreateDatum::accepted($request->query('datum'));
        $active = CulturalOrganizerContext::get($user);

        if ($active === null) {
            return view('cultural-calendar.moderator-events.select-context', [
                'organizers' => CulturalOrganizerContext::availableOrganizers($user),
                'contextReturn' => 'event-create',
                'contextDatum' => $datum,
            ]);
        }

        return view('cultural-calendar.moderator-events.create', array_merge(
            $this->formCatalogs(),
            [
                'activeOrganizer' => $active,
                'prefillDatum' => $datum,
                'locations' => CulturalLocation::query()->active()->orderedByName()->get(),
                'createFormToken' => $this->createFormGuard->issue($user),
            ]
        ));
    }

    public function previewSchedule(CulturalModeratorOccurrenceGenerateRequest $request): JsonResponse
    {
        CulturalModeratorEventAccess::assertActiveModerator($request->user());

        try {
            $payload = $request->domainPayload();
            $rows = $this->occurrenceGenerator->preview(
                $payload,
                null,
                isset($payload['manifestation_id']) ? (int) $payload['manifestation_id'] : null,
            );
        } catch (CulturalEventDomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'count' => count($rows),
            'rows' => $rows,
        ]);
    }

    public function confirmSchedule(\App\Http\Requests\CulturalModeratorOccurrenceConfirmRequest $request): JsonResponse
    {
        CulturalModeratorEventAccess::assertActiveModerator($request->user());

        try {
            $rows = $this->occurrenceGenerator->normalizePreparedRows($request->occurrenceRows());
        } catch (CulturalEventDomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'count' => count($rows),
            'rows' => $rows,
        ]);
    }

    public function store(CulturalModeratorEventEntryStoreRequest $request): RedirectResponse
    {
        $rows = $request->occurrencePayloads();
        $submit = $request->wantsSubmit();
        $proposeFeatured = $request->wantsFeaturedProposal();
        $user = $request->user();

        try {
            $outcome = $this->createFormGuard->run(
                $request->createFormToken(),
                $user,
                function () use ($request, $rows, $submit, $proposeFeatured, $user) {
                    $entry = $this->coverBinder->persistDirectEvent(
                        $request->domainPayload(),
                        $user,
                        $request->file('cover_file'),
                        $request->wantsCoverRemoved(),
                        null,
                        function (array $payload) use ($user, $rows, $submit, $proposeFeatured) {
                            return DB::transaction(function () use ($user, $payload, $rows, $submit, $proposeFeatured) {
                                $entry = $this->eventWriter->createDraft($user, $payload, false);
                                foreach ($rows as $row) {
                                    $this->occurrenceWriter->create($entry, $row);
                                }

                                if ($proposeFeatured) {
                                    $entry = $this->featuredProposalService->propose($entry->fresh(), $user, true, false);
                                }

                                if ($submit) {
                                    $entry = $this->eventLifecycle->submitForApproval($entry->fresh(), $user, false);
                                }

                                return $entry->fresh();
                            });
                        },
                    );

                    return [
                        'entry_id' => (int) $entry->id,
                        'submitted' => $submit,
                        'featured_proposed' => $proposeFeatured,
                    ];
                },
            );
        } catch (CulturalEventDomainException $e) {
            return $this->storeFailedRedirect($request, $e->getMessage());
        }

        $entry = CulturalEventEntry::query()->findOrFail($outcome['entry_id']);

        if (! $outcome['replayed']) {
            $this->eventWriter->emitCreated($entry, $user);
            if ($outcome['featured_proposed']) {
                $this->featuredProposalService->emitProposed($entry, $user, true);
            }
            if ($outcome['submitted']) {
                $this->eventLifecycle->emitSubmitted($entry, $user);
            }
        }

        if ($outcome['submitted']) {
            return redirect()
                ->route('cultural-moderator-events.edit', $entry)
                ->with('status', 'Događaj je poslat na odobrenje.');
        }

        return redirect()
            ->route('cultural-moderator-events.edit', $entry)
            ->with('status', 'Nacrt događaja je kreiran.');
    }

    private function storeFailedRedirect(
        CulturalModeratorEventEntryStoreRequest $request,
        string $message,
    ): RedirectResponse {
        $redirect = redirect()
            ->back()
            ->withInput()
            ->withErrors(['domain' => $message]);

        if ($request->hasFile('cover_file')) {
            $redirect->with(
                'cover_reselect',
                'Naslovna fotografija nije sačuvana. Izaberite fotografiju ponovo prije sljedećeg čuvanja ili slanja.'
            );
        }

        return $redirect;
    }

    public function proposeFeatured(
        CulturalModeratorFeaturedProposalRequest $request,
        CulturalEventEntry $moderator_dogadjaj,
    ): RedirectResponse {
        try {
            $this->featuredProposalService->propose(
                $moderator_dogadjaj,
                $request->user(),
                $request->desiredFeatured()
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-events.edit', $moderator_dogadjaj)
            ->with('status', $request->desiredFeatured()
                ? 'Predlog isticanja je podnesen.'
                : 'Predlog uklanjanja isticanja je podnesen.');
    }

    public function withdrawFeaturedProposal(
        CulturalModeratorFeaturedProposalRequest $request,
        CulturalEventEntry $moderator_dogadjaj,
    ): RedirectResponse {
        try {
            $this->featuredProposalService->withdraw($moderator_dogadjaj, $request->user());
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-events.edit', $moderator_dogadjaj)
            ->with('status', 'Predlog isticanja je povučen.');
    }

    public function edit(Request $request, CulturalEventEntry $moderator_dogadjaj): View|RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorEventAccess::assertCanAccessEntry($user, $moderator_dogadjaj);

        $moderator_dogadjaj->load(['organizer', 'category', 'coverMedia', 'tags', 'occurrences.location']);

        if ($moderator_dogadjaj->isPendingApproval()) {
            return view('cultural-calendar.moderator-events.show-pending', [
                'entry' => $moderator_dogadjaj,
                'activeOrganizer' => $moderator_dogadjaj->organizer,
            ]);
        }

        if ($moderator_dogadjaj->isRejected()) {
            return view('cultural-calendar.moderator-events.show-rejected', [
                'entry' => $moderator_dogadjaj,
                'activeOrganizer' => $moderator_dogadjaj->organizer,
            ]);
        }

        if ($moderator_dogadjaj->isPublished()) {
            $activeProposal = CulturalEventChangeProposal::query()
                ->where('active_for_event_id', $moderator_dogadjaj->id)
                ->first();

            return view('cultural-calendar.moderator-events.show-published', [
                'entry' => $moderator_dogadjaj,
                'activeOrganizer' => $moderator_dogadjaj->organizer,
                'activeProposal' => $activeProposal,
                'locations' => \App\Models\CulturalLocation::query()
                    ->active()
                    ->orderedByName()
                    ->get(),
            ]);
        }

        CulturalModeratorEventAccess::assertCanEditDraft($user, $moderator_dogadjaj);

        $stash = $this->draftEditFormStash->restoreOldInput(
            $request,
            $user,
            $moderator_dogadjaj,
            'moderator',
        );

        return view('cultural-calendar.moderator-events.edit', array_merge(
            $this->formCatalogs($moderator_dogadjaj),
            [
                'entry' => $moderator_dogadjaj,
                'activeOrganizer' => $moderator_dogadjaj->organizer,
                'locations' => \App\Models\CulturalLocation::query()
                    ->active()
                    ->orderedByName()
                    ->get(),
                'editFormToken' => $this->draftEditFormGuard->issue($user, 'moderator', (int) $moderator_dogadjaj->id),
                'draftEditStash' => $stash,
            ]
        ));
    }

    public function stashDraftEdit(Request $request, CulturalEventEntry $moderator_dogadjaj): JsonResponse
    {
        CulturalModeratorEventAccess::assertCanEditDraft($request->user(), $moderator_dogadjaj);

        $file = $request->file('cover_file');
        if ($file !== null && ! $file->isValid()) {
            $request->files->remove('cover_file');
            $file = null;
        }

        $request->validate([
            'cover_file' => ['nullable', 'file', 'max:'.\App\Services\CulturalMedia\CulturalMediaFileValidator::MAX_KILOBYTES],
        ]);

        $this->draftEditFormStash->put(
            $request->user(),
            $moderator_dogadjaj,
            'moderator',
            $request->all(),
            $file,
        );

        return response()->json(['stashed' => true]);
    }

    public function previewDraftEditCover(Request $request, CulturalEventEntry $moderator_dogadjaj)
    {
        CulturalModeratorEventAccess::assertCanEditDraft($request->user(), $moderator_dogadjaj);

        $preview = $this->draftEditFormStash->preview($request->user(), $moderator_dogadjaj, 'moderator');
        abort_if($preview === null, 404);

        return $preview;
    }

    public function update(
        CulturalModeratorEventEntryUpdateRequest $request,
        CulturalEventEntry $moderator_dogadjaj,
    ): RedirectResponse {
        if (! $request->isReplay()) {
            CulturalModeratorEventAccess::assertCanEditDraft($request->user(), $moderator_dogadjaj);
        }

        if ($request->usesDraftEditWorkflow()) {
            $file = $request->file('cover_file');
            if ($file === null && $request->boolean('cover_stash_keep') && ! $request->wantsCoverRemoved()) {
                $file = $this->draftEditFormStash->uploadedCover($request->user(), $moderator_dogadjaj, 'moderator');
            }

            try {
                $outcome = $this->draftEditPersister->persist(
                    $moderator_dogadjaj,
                    $request->user(),
                    'moderator',
                    $request->domainPayload(),
                    $file,
                    $request->wantsCoverRemoved(),
                    $request->wantsSubmit(),
                    false,
                    false,
                    $request->editFormToken(),
                );
            } catch (CulturalEventDomainException $e) {
                $redirect = redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['domain' => $e->getMessage()]);

                if ($request->hasFile('cover_file')) {
                    $redirect->with(
                        'cover_reselect',
                        'Naslovna fotografija nije sačuvana. Izaberite fotografiju ponovo prije sljedećeg čuvanja ili slanja.'
                    );
                }

                return $redirect;
            }

            return redirect()
                ->route('cultural-moderator-events.edit', $outcome['entry'])
                ->with('status', $outcome['submitted']
                    ? 'Događaj je poslat na odobrenje.'
                    : 'Nacrt je ažuriran.');
        }

        try {
            $this->coverBinder->persistDirectEvent(
                $request->domainPayload(),
                $request->user(),
                $request->file('cover_file'),
                $request->wantsCoverRemoved(),
                $moderator_dogadjaj,
                fn (array $payload) => $this->eventWriter->updateContent(
                    $moderator_dogadjaj,
                    $request->user(),
                    $payload
                ),
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-events.edit', $moderator_dogadjaj)
            ->with('status', 'Nacrt je ažuriran.');
    }

    public function submit(CulturalEventEntry $moderator_dogadjaj): RedirectResponse
    {
        $user = auth()->user();
        CulturalModeratorEventAccess::assertCanSubmit($user, $moderator_dogadjaj);

        try {
            $this->eventLifecycle->submitForApproval($moderator_dogadjaj, $user);
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-events.edit', $moderator_dogadjaj)
            ->with('status', 'Događaj je poslat na odobrenje.');
    }

    /**
     * Objavljen → Otkazan (BM-MOD-16 / BR-063). Poslovna logika u EventLifecycle::cancel.
     */
    public function cancel(
        CulturalModeratorEventEntryCancelRequest $request,
        CulturalEventEntry $moderator_dogadjaj,
    ): RedirectResponse {
        CulturalModeratorEventAccess::assertCanAccessEntry($request->user(), $moderator_dogadjaj);

        try {
            $this->eventLifecycle->cancel(
                $moderator_dogadjaj,
                $request->user(),
                $request->optionalReason()
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['cancellation_reason' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-moderator-events.index')
            ->with('status', 'Događaj je otkazan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formCatalogs(?CulturalEventEntry $entry = null): array
    {
        $categories = CulturalCategory::query()
            ->where('status', CulturalCategory::STATUS_ACTIVE)
            ->orderBy('naziv')
            ->orderBy('id')
            ->get();
        $tags = CulturalTag::query()
            ->where('status', CulturalTag::STATUS_ACTIVE)
            ->orderBy('naziv')
            ->orderBy('id')
            ->get();

        if ($entry !== null) {
            if ($entry->category && ! $categories->contains('id', $entry->category_id)) {
                $categories = $categories->prepend($entry->category)->unique('id')->values();
            }
            foreach ($entry->tags as $tag) {
                if (! $tags->contains('id', $tag->id)) {
                    $tags = $tags->prepend($tag)->unique('id')->values();
                }
            }
        }

        return compact('categories', 'tags');
    }
}
