<?php

namespace App\Http\Controllers;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\CulturalEventEntryCancelRequest;
use App\Http\Requests\CulturalEventEntryCancellationReasonRequest;
use App\Http\Requests\CulturalEventEntryFeaturedDecisionRequest;
use App\Http\Requests\CulturalEventEntryFeaturedRequest;
use App\Http\Requests\CulturalEventEntryLinkOrganizerRequest;
use App\Http\Requests\CulturalEventEntryPublishRequest;
use App\Http\Requests\CulturalEventEntryRejectRequest;
use App\Http\Requests\CulturalEventEntryReturnRequest;
use App\Http\Requests\CulturalEventEntryStoreRequest;
use App\Http\Requests\CulturalOccurrenceGenerateRequest;
use App\Http\Requests\CulturalEventEntryUpdateRequest;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOrganizer;
use App\Models\CulturalTag;
use App\Services\CulturalEventDomain\DraftEventEditFormGuard;
use App\Services\CulturalEventDomain\DraftEventEditFormStash;
use App\Services\CulturalEventDomain\DraftEventEditPersister;
use App\Services\CulturalEventDomain\EditorEventCreateFormGuard;
use App\Services\CulturalEventDomain\EventCoverBinder;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalEventDomain\PendingEventRejectionEligibility;
use App\Support\CalendarCreateDatum;
use App\Support\CulturalEditorPendingInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Sprint 3A.2–3A.4 — Draft / lifecycle / published-cancelled ops (nije TS-010).
 */
class CulturalEventEntryController extends Controller
{
    public function __construct(
        private readonly EventWriter $eventWriter,
        private readonly EventLifecycle $eventLifecycle,
        private readonly EventCoverBinder $coverBinder,
        private readonly OccurrenceGenerator $occurrenceGenerator,
        private readonly OccurrenceWriter $occurrenceWriter,
        private readonly EditorEventCreateFormGuard $createFormGuard,
        private readonly FeaturedProposalService $featuredProposalService,
        private readonly DraftEventEditFormGuard $draftEditFormGuard,
        private readonly DraftEventEditFormStash $draftEditFormStash,
        private readonly DraftEventEditPersister $draftEditPersister,
        private readonly \App\Services\CulturalEventDomain\FeaturedQueueService $featuredQueueService,
    ) {}

    public function index(\Illuminate\Http\Request $request): View
    {
        $query = CulturalEventEntry::query()
            ->with(['organizer', 'category', 'occurrences', 'featuredQueueEntry'])
            ->withCount('occurrences');

        $status = $request->query('status');
        if (is_string($status) && in_array($status, CulturalEventEntry::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($request->query('organizer') === 'none') {
            $query->whereNull('organizer_id');
        }

        $featuredQueue = $request->query('featured_queue') === '1';
        if ($featuredQueue) {
            $query->whereHas('featuredQueueEntry');
        }

        $featuredProposalStatus = $request->query('featured_proposal_status');
        $featuredProposalPending = $featuredProposalStatus === CulturalEventEntry::FEATURED_PROPOSAL_PENDING;
        if ($featuredProposalPending) {
            $query->where('featured_proposal_status', CulturalEventEntry::FEATURED_PROPOSAL_PENDING)
                ->whereIn('status', CulturalEditorPendingInbox::featuredProposalCountableStatuses());
            app(PendingEventRejectionEligibility::class)->excludePendingEventsEligibleForRejection($query);
        }

        $entries = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('cultural-calendar.admin.event-entries.index', [
            'entries' => $entries,
            'activeFilters' => [
                'status' => is_string($status) && in_array($status, CulturalEventEntry::STATUSES, true) ? $status : null,
                'organizer' => $request->query('organizer') === 'none' ? 'none' : null,
                'featured_proposal_status' => $featuredProposalPending
                    ? CulturalEventEntry::FEATURED_PROPOSAL_PENDING
                    : null,
                'featured_queue' => $featuredQueue ? '1' : null,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('cultural-calendar.admin.event-entries.create', array_merge(
            $this->formCatalogs(),
            [
                'prefillDatum' => CalendarCreateDatum::accepted($request->query('datum')),
                'locations' => \App\Models\CulturalLocation::query()->active()->orderedByName()->get(),
                'createFormToken' => $this->createFormGuard->issue($request->user()),
            ]
        ));
    }

    public function previewSchedule(CulturalOccurrenceGenerateRequest $request): JsonResponse
    {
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

    public function confirmSchedule(\App\Http\Requests\CulturalOccurrenceConfirmRequest $request): JsonResponse
    {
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

    public function store(CulturalEventEntryStoreRequest $request): RedirectResponse
    {
        $rows = $request->occurrencePayloads();
        $publish = $request->wantsPublish();
        $publishWithoutFeaturing = $request->wantsPublishWithoutFeaturing();
        $user = $request->user();

        try {
            $outcome = $this->createFormGuard->run(
                $request->createFormToken(),
                $user,
                function () use ($request, $rows, $publish, $publishWithoutFeaturing, $user) {
                    $entry = $this->coverBinder->persistDirectEvent(
                        $request->domainPayload(),
                        $user,
                        $request->file('cover_file'),
                        $request->wantsCoverRemoved(),
                        null,
                        function (array $payload) use ($user, $rows, $publish, $publishWithoutFeaturing) {
                            return DB::transaction(function () use ($user, $payload, $rows, $publish, $publishWithoutFeaturing) {
                                $entry = $this->eventWriter->createDraft($user, $payload, false);
                                foreach ($rows as $row) {
                                    $this->occurrenceWriter->create($entry, $row);
                                }

                                if ($publish) {
                                    $entry = $this->eventLifecycle->publishDirectly(
                                        $entry->fresh(),
                                        $user,
                                        false,
                                        $publishWithoutFeaturing
                                    );
                                }

                                return $entry->fresh();
                            });
                        },
                    );

                    return [
                        'entry_id' => (int) $entry->id,
                        'published' => $publish,
                    ];
                },
            );
        } catch (CulturalEventDomainException $e) {
            return $this->storeFailedRedirect($request, $e->getMessage());
        }

        $entry = CulturalEventEntry::query()->findOrFail($outcome['entry_id']);

        if (! $outcome['replayed']) {
            $this->eventWriter->emitCreated($entry, $user);
            if ($outcome['published']) {
                $this->eventLifecycle->emitPublished($entry, $user);
            }
            if ($entry->hasFeaturingApproval() || $entry->featured) {
                $this->eventWriter->emitFeaturedChange($entry, $user, true, $entry->updated_at ?? now());
            }
        }

        if ($outcome['published']) {
            $status = $entry->isQueuedForFeaturing()
                ? 'Događaj je objavljen i stavljen u red čekanja za isticanje.'
                : 'Događaj je direktno objavljen.';

            return redirect()
                ->route('cultural-event-entries.edit', $entry)
                ->with('status', $status);
        }

        $datum = CalendarCreateDatum::accepted($request->input('prefill_datum'));

        return redirect()
            ->route('cultural-event-entries.edit', array_filter([
                'kanonski_dogadjaj' => $entry,
                'datum' => $datum,
            ]))
            ->with('status', 'Događaj je sačuvan.');
    }

    private function storeFailedRedirect(
        CulturalEventEntryStoreRequest $request,
        string $message,
        bool $featuredLimit = false,
    ): RedirectResponse {
        $redirect = redirect()
            ->back()
            ->withInput()
            ->withErrors(['domain' => $message]);

        if ($featuredLimit) {
            $redirect->with('featured_limit', true);
        }

        if ($request->hasFile('cover_file')) {
            $redirect->with(
                'cover_reselect',
                'Naslovna fotografija nije sačuvana. Izaberite fotografiju ponovo prije sljedećeg čuvanja ili objave.'
            );
        }

        return $redirect;
    }

    public function edit(Request $request, CulturalEventEntry $kanonski_dogadjaj): View|RedirectResponse
    {
        $kanonski_dogadjaj->load(['organizer', 'category', 'coverMedia', 'tags', 'occurrences.location', 'featuredQueueEntry']);

        if ($kanonski_dogadjaj->isPendingApproval()) {
            $eligibility = app(PendingEventRejectionEligibility::class);

            return view('cultural-calendar.admin.event-entries.show-pending', [
                'entry' => $kanonski_dogadjaj,
                'eligibleForRejection' => $eligibility->isEligibleForRejection($kanonski_dogadjaj),
                'canApprove' => $eligibility->canApprove($kanonski_dogadjaj),
                'canReturnToDraft' => $eligibility->canReturnToDraft($kanonski_dogadjaj),
                'rejectionWarning' => $eligibility->warningText($kanonski_dogadjaj),
                'defaultRejectionReason' => $eligibility->defaultRejectionReason($kanonski_dogadjaj),
                'blocksFeaturingDecisions' => $eligibility->blocksFeaturingDecisions($kanonski_dogadjaj),
                'archivedManifestationBlocksPublish' => $kanonski_dogadjaj->manifestation_id !== null
                    && (bool) $kanonski_dogadjaj->manifestation?->isArchived(),
            ]);
        }

        if ($kanonski_dogadjaj->isRejected()) {
            return view('cultural-calendar.admin.event-entries.show-rejected', [
                'entry' => $kanonski_dogadjaj,
            ]);
        }

        if ($kanonski_dogadjaj->isPublished()) {
            if ($kanonski_dogadjaj->isDirectFlowPublishedContentEditable()) {
                $activeOrganizers = CulturalOrganizer::query()->active()->orderedByName()->get();

                return view('cultural-calendar.admin.event-entries.edit', array_merge(
                    $this->formCatalogs($kanonski_dogadjaj),
                    [
                        'entry' => $kanonski_dogadjaj,
                        'publishedDirectEdit' => true,
                        'activeOrganizers' => $activeOrganizers,
                        'locations' => \App\Models\CulturalLocation::query()
                            ->active()
                            ->orderedByName()
                            ->get(),
                        'prefillDatum' => $this->firstOccurrencePrefill($request, $kanonski_dogadjaj),
                    ]
                ));
            }

            return view('cultural-calendar.admin.event-entries.show-published', [
                'entry' => $kanonski_dogadjaj,
                'activeOrganizers' => collect(),
                'locations' => \App\Models\CulturalLocation::query()
                    ->active()
                    ->orderedByName()
                    ->get(),
            ]);
        }

        if ($kanonski_dogadjaj->isCancelled()) {
            return view('cultural-calendar.admin.event-entries.show-cancelled', [
                'entry' => $kanonski_dogadjaj,
            ]);
        }

        if (! $kanonski_dogadjaj->isDraft()) {
            return redirect()
                ->route('cultural-event-entries.index')
                ->withErrors(['domain' => 'U ovom koraku mogu se uređivati samo nacrti.']);
        }

        $stash = $this->draftEditFormStash->restoreOldInput(
            $request,
            $request->user(),
            $kanonski_dogadjaj,
            'editor',
        );

        return view('cultural-calendar.admin.event-entries.edit', array_merge(
            $this->formCatalogs($kanonski_dogadjaj),
            [
                'entry' => $kanonski_dogadjaj,
                'publishedDirectEdit' => false,
                'locations' => \App\Models\CulturalLocation::query()
                    ->active()
                    ->orderedByName()
                    ->get(),
                'prefillDatum' => $this->firstOccurrencePrefill($request, $kanonski_dogadjaj),
                'editFormToken' => $this->draftEditFormGuard->issue($request->user(), 'editor', (int) $kanonski_dogadjaj->id),
                'draftEditStash' => $stash,
            ]
        ));
    }

    public function stashDraftEdit(Request $request, CulturalEventEntry $kanonski_dogadjaj): JsonResponse
    {
        abort_unless($request->user() !== null && $kanonski_dogadjaj->isDraft(), 403);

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
            $kanonski_dogadjaj,
            'editor',
            $request->all(),
            $file,
        );

        return response()->json(['stashed' => true]);
    }

    public function previewDraftEditCover(Request $request, CulturalEventEntry $kanonski_dogadjaj)
    {
        abort_unless($request->user() !== null && $kanonski_dogadjaj->isDraft(), 403);

        $preview = $this->draftEditFormStash->preview($request->user(), $kanonski_dogadjaj, 'editor');
        abort_if($preview === null, 404);

        return $preview;
    }

    private function firstOccurrencePrefill(Request $request, CulturalEventEntry $entry): ?string
    {
        if ($entry->occurrences->isNotEmpty()) {
            return null;
        }

        return CalendarCreateDatum::accepted($request->query('datum'));
    }

    public function update(
        CulturalEventEntryUpdateRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        if (! $kanonski_dogadjaj->isDraft() && ! $kanonski_dogadjaj->isDirectFlowPublishedContentEditable()) {
            return redirect()
                ->route('cultural-event-entries.index')
                ->withErrors(['domain' => 'Izmjena sadržaja nije dozvoljena za ovaj događaj.']);
        }

        $flash = $kanonski_dogadjaj->isPublished()
            ? 'Izmjene događaja su sačuvane.'
            : 'Događaj je sačuvan.';

        if ($request->usesDraftEditWorkflow() && ($kanonski_dogadjaj->isDraft() || $request->isReplay())) {
            return $this->persistDraftEdit($request, $kanonski_dogadjaj);
        }

        try {
            $this->coverBinder->persistDirectEvent(
                $request->domainPayload(),
                $request->user(),
                $request->file('cover_file'),
                $request->wantsCoverRemoved(),
                $kanonski_dogadjaj,
                fn (array $payload) => $this->eventWriter->updateContent(
                    $kanonski_dogadjaj,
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
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', $flash);
    }

    private function persistDraftEdit(
        CulturalEventEntryUpdateRequest $request,
        CulturalEventEntry $entry,
    ): RedirectResponse {
        $file = $request->file('cover_file');
        if ($file === null && $request->boolean('cover_stash_keep') && ! $request->wantsCoverRemoved()) {
            $file = $this->draftEditFormStash->uploadedCover($request->user(), $entry, 'editor');
        }

        try {
            $outcome = $this->draftEditPersister->persist(
                $entry,
                $request->user(),
                'editor',
                $request->domainPayload(),
                $file,
                $request->wantsCoverRemoved(),
                false,
                $request->wantsPublish(),
                $request->wantsPublishWithoutFeaturing(),
                $request->editFormToken(),
            );
        } catch (CulturalEventDomainException $e) {
            return $this->draftEditFailedRedirect($request, $e->getMessage());
        }

        if ($outcome['published']) {
            $published = $outcome['entry'];
            $status = $published->isQueuedForFeaturing()
                ? 'Događaj je objavljen i stavljen u red čekanja za isticanje.'
                : 'Događaj je direktno objavljen.';

            return redirect()
                ->route('cultural-event-entries.edit', $published)
                ->with('status', $status);
        }

        return redirect()
            ->route('cultural-event-entries.edit', $outcome['entry'])
            ->with('status', 'Događaj je sačuvan.');
    }

    private function draftEditFailedRedirect(
        CulturalEventEntryUpdateRequest $request,
        string $message,
        bool $featuredLimit = false,
    ): RedirectResponse {
        $redirect = redirect()
            ->back()
            ->withInput()
            ->withErrors(['domain' => $message]);

        if ($featuredLimit) {
            $redirect->with('featured_limit', true)
                ->with('featured_limit_entry_id', $request->route('kanonski_dogadjaj')?->id);
        }

        if ($request->hasFile('cover_file')) {
            $redirect->with(
                'cover_reselect',
                'Naslovna fotografija nije sačuvana. Izaberite fotografiju ponovo prije sljedećeg čuvanja ili objave.'
            );
        }

        return $redirect;
    }

    /**
     * PATCH-063 — trajno brisanje Urednik direct-flow Događaja u pripremi.
     */
    public function destroy(CulturalEventEntry $kanonski_dogadjaj): RedirectResponse
    {
        try {
            $this->eventWriter->destroyNeverPublishedDraft($kanonski_dogadjaj, request()->user());
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-event-entries.index')
            ->with('status', 'Događaj je obrisan.');
    }

    public function submit(CulturalEventEntry $kanonski_dogadjaj): RedirectResponse
    {
        abort(403);
    }

    public function approve(
        CulturalEventEntryPublishRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventLifecycle->approve(
                $kanonski_dogadjaj,
                $request->user(),
                $request->wantsPublishWithoutFeaturing(),
                $request->wantsApproveWithFeaturing()
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        $fresh = $kanonski_dogadjaj->fresh();
        $status = 'Događaj je odobren i objavljen.';
        if ($fresh?->featuredDisplayLabel() === 'Istaknut') {
            $status = 'Događaj je odobren, objavljen i istaknut.';
        } elseif ($fresh?->isQueuedForFeaturing()) {
            $status = 'Događaj je odobren, objavljen i stavljen na čekanje za isticanje.';
        } elseif ($request->wantsPublishWithoutFeaturing() || $request->wantsApproveWithFeaturing() === false) {
            $status = 'Događaj je odobren i objavljen bez isticanja.';
        }

        return redirect()
            ->route('cultural-event-entries.index')
            ->with('status', $status);
    }

    /**
     * Nacrt bez Organizatora → Objavljen (PO-DG-05 / BR-018). Domen = EventLifecycle::publishDirectly.
     */
    public function publish(
        CulturalEventEntryPublishRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventLifecycle->publishDirectly(
                $kanonski_dogadjaj,
                $request->user(),
                true,
                $request->wantsPublishWithoutFeaturing()
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        $fresh = $kanonski_dogadjaj->fresh();
        $status = $fresh?->isQueuedForFeaturing()
            ? 'Događaj je objavljen i stavljen u red čekanja za isticanje.'
            : 'Događaj je direktno objavljen.';

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', $status);
    }

    public function returnToDraft(
        CulturalEventEntryReturnRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventLifecycle->returnToDraft(
                $kanonski_dogadjaj,
                $request->user(),
                (string) $request->validated('return_reason')
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['return_reason' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', 'Događaj je vraćen na doradu.');
    }

    public function reject(
        CulturalEventEntryRejectRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventLifecycle->reject(
                $kanonski_dogadjaj,
                $request->user(),
                (string) $request->validated('rejection_reason')
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['rejection_reason' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', 'Događaj je odbijen.');
    }

    public function cancel(
        CulturalEventEntryCancelRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventLifecycle->cancel(
                $kanonski_dogadjaj,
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
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', 'Događaj je otkazan.');
    }

    public function updateCancellationReason(
        CulturalEventEntryCancellationReasonRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        if (! $kanonski_dogadjaj->isCancelled()) {
            return redirect()
                ->route('cultural-event-entries.index')
                ->withErrors(['domain' => 'Razlog otkazivanja može se mijenjati samo za otkazan Događaj.']);
        }

        try {
            $this->eventWriter->updateContent($kanonski_dogadjaj, $request->user(), [
                'cancellation_reason' => $request->validated('cancellation_reason'),
            ]);
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['cancellation_reason' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', 'Razlog otkazivanja je sačuvan.');
    }

    public function updateFeatured(
        CulturalEventEntryFeaturedRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventWriter->updateContent($kanonski_dogadjaj, $request->user(), [
                'featured' => (bool) $request->validated('featured'),
            ]);
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        $fresh = $kanonski_dogadjaj->fresh();
        $on = (bool) $request->validated('featured');
        $status = 'Isticanje je uklonjeno.';
        if ($on && $fresh?->isQueuedForFeaturing()) {
            $status = 'Događaj je stavljen u red čekanja za isticanje.';
        } elseif ($on && $fresh?->featured) {
            $status = 'Događaj je istaknut.';
        } elseif ($on) {
            $status = 'Isticanje je odobreno.';
        }

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', $status);
    }

    public function removeFromFeaturedQueue(
        Request $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->featuredQueueService->removeFromQueue($kanonski_dogadjaj, $request->user());
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->back()
            ->with('status', 'Događaj je uklonjen iz reda čekanja.');
    }

    public function decideFeaturedProposal(
        CulturalEventEntryFeaturedDecisionRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            if ($kanonski_dogadjaj->isPendingApproval()) {
                throw new CulturalEventDomainException(
                    'O predlogu isticanja na događaju na odobrenju odlučuje se zajedno sa objavom.'
                );
            }

            if ($request->validated('decision') === 'accept') {
                $this->featuredProposalService->accept($kanonski_dogadjaj, $request->user());
                $status = 'Predlog isticanja je prihvaćen.';
            } else {
                $this->featuredProposalService->reject($kanonski_dogadjaj, $request->user());
                $status = 'Predlog isticanja je odbijen.';
            }
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', $status);
    }

    /**
     * BR-052 — naknadno povezivanje Objavljenog Događaja bez Organizatora.
     */
    public function linkOrganizer(
        CulturalEventEntryLinkOrganizerRequest $request,
        CulturalEventEntry $kanonski_dogadjaj,
    ): RedirectResponse {
        try {
            $this->eventWriter->linkOrganizer(
                $kanonski_dogadjaj,
                $request->user(),
                (int) $request->validated('organizer_id')
            );
        } catch (CulturalEventDomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['domain' => $e->getMessage()]);
        }

        return redirect()
            ->route('cultural-event-entries.edit', $kanonski_dogadjaj)
            ->with('status', 'Događaj je povezan sa Organizatorom.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formCatalogs(?CulturalEventEntry $entry = null): array
    {
        $organizers = CulturalOrganizer::query()->active()->orderedByName()->get();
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
            if ($entry->organizer && ! $organizers->contains('id', $entry->organizer_id)) {
                $organizers = $organizers->prepend($entry->organizer)->unique('id')->values();
            }
            if ($entry->category && ! $categories->contains('id', $entry->category_id)) {
                $categories = $categories->prepend($entry->category)->unique('id')->values();
            }
            foreach ($entry->tags as $tag) {
                if (! $tags->contains('id', $tag->id)) {
                    $tags = $tags->prepend($tag)->unique('id')->values();
                }
            }
        }

        return compact('organizers', 'categories', 'tags');
    }
}
