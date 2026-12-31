<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEmitter;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use App\Services\Newsletter\NewsletterPriorityChangeRecorder;
use App\Support\CulturalPortalAccess;
use Illuminate\Support\Facades\DB;

/**
 * Lifecycle Događaja (TS-003). Odvojen od statusa Održavanja.
 */
final class EventLifecycle
{
    public function __construct(
        private readonly NewsletterPriorityChangeRecorder $priorityChangeRecorder,
        private readonly CulturalActivityEmitter $activityEmitter,
        private readonly FeaturedLimitGuard $featuredLimitGuard,
        private readonly FeaturedQueueService $featuredQueueService,
        private readonly FeaturedProposalService $featuredProposalService,
        private readonly PendingEventRejectionEligibility $rejectionEligibility,
        private readonly OccurrenceExpiryGuard $expiryGuard,
        private readonly ManifestationPeriodConsistency $periodConsistency,
    ) {}

    /**
     * Nacrt → Na odobrenju.
     * PO-EV-WF-01 / BM-ST-04 — Događaj bez registrovanog Organizatora ne šalje se na odobrenje
     * (urednički tok = direktna objava).
     */
    public function submitForApproval(CulturalEventEntry $entry, User $actor, bool $emitActivity = true): CulturalEventEntry
    {
        if ($entry->organizer_id === null) {
            throw new CulturalEventDomainException(
                'Događaj bez Organizatora ne šalje se na odobrenje; koristite direktnu objavu.'
            );
        }

        $this->assertActorMaySubmitForApproval($entry, $actor);
        $this->assertTransition($entry, CulturalEventEntry::STATUS_PENDING_APPROVAL);
        $this->assertReadyForPublishGate($entry);
        $this->expiryGuard->assertHasPublishableOccurrence($entry);

        $isResubmit = $entry->first_submitted_at !== null;
        $fromStatus = $entry->status;
        $persistAt = now();
        $updated = DB::transaction(function () use ($entry, $actor, &$persistAt) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->lockOccurrencesOf($locked);
            $locked->load('occurrences');

            $this->assertActorMaySubmitForApproval($locked, $actor);
            $this->assertTransition($locked, CulturalEventEntry::STATUS_PENDING_APPROVAL);
            $this->assertReadyForPublishGate($locked);
            $this->expiryGuard->assertHasPublishableOccurrence($locked);

            $locked->status = CulturalEventEntry::STATUS_PENDING_APPROVAL;
            $locked->last_modified_by = $actor->id;
            if ($locked->first_submitted_at === null) {
                $locked->first_submitted_at = now();
            }
            $locked->save();
            $persistAt = $locked->updated_at?->copy() ?? now();

            return $locked->fresh();
        });
        if ($emitActivity) {
            $this->emitSubmitted($updated, $actor, $isResubmit, $fromStatus, $persistAt);
        }

        return $updated;
    }

    public function emitSubmitted(
        CulturalEventEntry $updated,
        User $actor,
        bool $isResubmit = false,
        ?string $fromStatus = null,
        mixed $persistAt = null,
    ): void {
        $catalogId = $isResubmit ? CulturalActivityCatalog::EV_04 : CulturalActivityCatalog::EV_02;
        $persistAt = $persistAt ?? ($updated->updated_at ?? now());
        $eventId = $isResubmit
            ? CulturalActivityEventId::repeatable($catalogId, (int) $updated->id, ['from' => $fromStatus], $persistAt)
            : CulturalActivityEventId::once($catalogId, (int) $updated->id);
        $this->activityEmitter->emitUser(
            $catalogId,
            $eventId,
            $actor,
            (int) $updated->id,
            $isResubmit ? ($updated->updated_at ?? now()) : ($updated->first_submitted_at ?? now()),
            ['entry_id' => (int) $updated->id],
            $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
        );
    }

    /**
     * Na odobrenju → Objavljen.
     */
    public function approve(
        CulturalEventEntry $entry,
        User $actor,
        bool $publishWithoutFeaturing = false,
        ?bool $approveWithFeaturing = null,
    ): CulturalEventEntry {
        $this->assertTransition($entry, CulturalEventEntry::STATUS_PUBLISHED);
        $this->assertReadyForPublishGate($entry);

        $proposalDecision = null;
        $hadApproval = $entry->hasFeaturingApproval();
        $featuredBefore = (bool) $entry->featured;
        $persistAt = now();

        $updated = $this->featuredLimitGuard->synchronized(function () use (
            $entry,
            $actor,
            $publishWithoutFeaturing,
            $approveWithFeaturing,
            &$proposalDecision,
            &$persistAt,
        ) {
            return DB::transaction(function () use (
                $entry,
                $actor,
                $publishWithoutFeaturing,
                $approveWithFeaturing,
                &$proposalDecision,
                &$persistAt,
            ) {
                [$expectedManifestationId, $lockedManifestation] = $this->lockLinkedManifestation($entry);

                /** @var CulturalEventEntry $locked */
                $locked = CulturalEventEntry::query()
                    ->whereKey($entry->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->assertPublishAllowedForLinkedManifestation($locked, $expectedManifestationId, $lockedManifestation);

                if ($locked->status !== CulturalEventEntry::STATUS_PENDING_APPROVAL) {
                    throw new CulturalEventDomainException(
                        'Objava nije dozvoljena iz trenutnog statusa događaja.'
                    );
                }

                $this->lockOccurrencesOf($locked);
                $locked->load('occurrences');

                $this->assertTransition($locked, CulturalEventEntry::STATUS_PUBLISHED);
                if (! $this->rejectionEligibility->canApprove($locked)) {
                    throw new CulturalEventDomainException(
                        'Događaj podoban za odbijanje ili bez održavanja ne može se odobriti.'
                    );
                }

                $this->assertReadyForPublishGate($locked);

                $publishWithoutFeaturing = $this->applyPendingProposalDecisionLocked(
                    $locked,
                    $actor,
                    $publishWithoutFeaturing,
                    $approveWithFeaturing,
                    $proposalDecision,
                );
                $locked->refresh();
                $locked->load('occurrences');

                $locked->status = CulturalEventEntry::STATUS_PUBLISHED;
                $locked->last_modified_by = $actor->id;
                if ($locked->first_submitted_at === null) {
                    $locked->first_submitted_at = now();
                }
                $this->stampFirstPublishedAt($locked);
                $locked->save();
                $locked->load('occurrences');

                $this->featuredQueueService->applyPublishFeaturingLocked($locked, $actor, $publishWithoutFeaturing);
                $updated = $locked->fresh(['featuredQueueEntry']);
                $persistAt = $updated?->updated_at?->copy() ?? now();

                return $updated;
            });
        });

        if (! $updated instanceof CulturalEventEntry) {
            throw new CulturalEventDomainException(
                'Objava nije dozvoljena iz trenutnog statusa događaja.'
            );
        }

        if ($proposalDecision !== null) {
            $this->featuredProposalService->emitDecision(
                $updated,
                $actor,
                $proposalDecision['accept'],
                $proposalDecision['desired'],
            );
            if ($proposalDecision['accept']) {
                $this->featuredProposalService->emitFeaturingAfterDecision(
                    $updated,
                    $actor,
                    $proposalDecision['desired'],
                    $hadApproval,
                    $featuredBefore,
                    $persistAt,
                );
            }
        }

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_05,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_05, (int) $updated->id),
            $actor,
            (int) $updated->id,
            $updated->first_published_at ?? now(),
            ['entry_id' => (int) $updated->id],
            $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
        );

        return $updated;
    }

    /**
     * Na odobrenju → Nacrt (BR-040: razlog obavezan).
     */
    public function returnToDraft(CulturalEventEntry $entry, User $actor, string $reason): CulturalEventEntry
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new CulturalEventDomainException('Razlog vraćanja na doradu je obavezan.');
        }

        $persistAt = now();
        $updated = DB::transaction(function () use ($entry, $actor, $reason, &$persistAt) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->lockOccurrencesOf($locked);
            $locked->load('occurrences');

            $this->assertTransition($locked, CulturalEventEntry::STATUS_DRAFT);

            if (! $this->rejectionEligibility->canReturnToDraft($locked)) {
                throw new CulturalEventDomainException(
                    'Događaj podoban za odbijanje ne može se vratiti na doradu.'
                );
            }

            $locked->status = CulturalEventEntry::STATUS_DRAFT;
            $locked->return_reason = $reason;
            $locked->last_modified_by = $actor->id;
            $locked->save();
            $persistAt = $locked->updated_at?->copy() ?? now();

            return $locked->fresh();
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_03,
            CulturalActivityEventId::repeatable(
                CulturalActivityCatalog::EV_03,
                (int) $updated->id,
                ['reason_digest' => hash('sha256', $reason)],
                $persistAt
            ),
            $actor,
            (int) $updated->id,
            $updated->updated_at ?? now(),
            ['entry_id' => (int) $updated->id],
            $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
        );

        return $updated;
    }

    /**
     * CR-012 — Na odobrenju → Odbijen. Konačna odluka; razlog obavezan.
     * Lock order: Event → Occurrence-i (id ASC).
     */
    public function reject(CulturalEventEntry $entry, User $actor, string $reason): CulturalEventEntry
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new CulturalEventDomainException('Razlog odbijanja je obavezan.');
        }

        $persistAt = now();
        $updated = DB::transaction(function () use ($entry, $actor, $reason, &$persistAt) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->lockOccurrencesOf($locked);
            $locked->load('occurrences');

            $this->assertTransition($locked, CulturalEventEntry::STATUS_REJECTED);

            if (! $this->rejectionEligibility->isEligibleForRejection($locked)) {
                throw new CulturalEventDomainException(
                    'Odbijanje je dozvoljeno samo kada su sva relevantna održavanja istekla ili otkazana.'
                );
            }

            $locked->status = CulturalEventEntry::STATUS_REJECTED;
            $locked->rejection_reason = $reason;
            $locked->rejected_by = $actor->id;
            $locked->rejected_at = now();
            $locked->last_modified_by = $actor->id;
            $locked->save();
            $persistAt = $locked->updated_at?->copy() ?? now();

            return $locked->fresh(['occurrences']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_26,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_26, (int) $updated->id),
            $actor,
            (int) $updated->id,
            $updated->rejected_at ?? $persistAt,
            ['entry_id' => (int) $updated->id],
            $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
        );

        return $updated;
    }

    /**
     * Nacrt → Objavljen (samo bez Organizatora).
     * Lock order: Event only (nema Proposal/Occurrence u ovom toku).
     * Fail-fast van TX; konačne odluke unutar TX nad zaključanim redom.
     * Ulaz mora biti Nacrt (ne Pending) — Pending → Objavljen ide preko approve.
     */
    public function publishDirectly(
        CulturalEventEntry $entry,
        User $actor,
        bool $emitActivity = true,
        bool $publishWithoutFeaturing = false,
    ): CulturalEventEntry {
        $this->assertIsDraftForDirectPublish($entry);

        if ($entry->organizer_id !== null) {
            throw new CulturalEventDomainException(
                'Direktna objava dozvoljena je samo Događaju bez Organizatora.'
            );
        }

        $this->assertReadyForPublishGate($entry);
        $this->expiryGuard->assertHasPublishableOccurrence($entry);

        $published = $this->publishLocked($entry, $actor, CulturalEventEntry::STATUS_DRAFT, $publishWithoutFeaturing);

        if ($emitActivity) {
            $this->emitPublished($published, $actor);
        }

        return $published;
    }

    public function emitPublished(CulturalEventEntry $published, User $actor): void
    {
        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_06,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_06, (int) $published->id),
            $actor,
            (int) $published->id,
            $published->first_published_at ?? now(),
            ['entry_id' => (int) $published->id],
        );
    }

    /**
     * Objavljen → Otkazan (terminalan za republish). Razlog je opcion (PATCH-063 / BR-295).
     * PO-AUTO-01: Planiran/Odgođen Održavanja → Otkazan u istoj atomskoj operaciji.
     * Lock order: aktivni Proposal-i → Event → Occurrence-i (id ASC).
     */
    public function cancel(CulturalEventEntry $entry, User $actor, ?string $reason = null): CulturalEventEntry
    {
        $this->assertTransition($entry, CulturalEventEntry::STATUS_CANCELLED);

        $reason = $reason !== null ? trim($reason) : null;
        if ($reason === '') {
            $reason = null;
        }

        $obsoleteProposalCovers = [];
        $cancelled = $this->featuredLimitGuard->synchronized(function () use ($entry, $actor, $reason, &$obsoleteProposalCovers) {
            return $this->cancelLocked($entry, $actor, $reason, $obsoleteProposalCovers);
        });

        app(EventChangeProposalLifecycle::class)
            ->cleanupObsoleteProposalCovers($obsoleteProposalCovers);

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_09,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_09, (int) $cancelled->id),
            $actor,
            (int) $cancelled->id,
            $cancelled->updated_at ?? now(),
            ['entry_id' => (int) $cancelled->id],
            $cancelled->organizer_id !== null ? (int) $cancelled->organizer_id : null,
        );

        return $cancelled;
    }

    /**
     * @param  list<int|string|null>  $obsoleteProposalCovers
     */
    private function cancelLocked(
        CulturalEventEntry $entry,
        User $actor,
        ?string $reason,
        array &$obsoleteProposalCovers,
    ): CulturalEventEntry {
        return DB::transaction(function () use ($entry, $actor, $reason, &$obsoleteProposalCovers) {
            // BR-012 slot — isti predikat kao createFromPublished (UNIQUE active_for_event_id).
            $lockedProposals = CulturalEventChangeProposal::query()
                ->where('active_for_event_id', $entry->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertTransition($locked, CulturalEventEntry::STATUS_CANCELLED);

            /** @var \Illuminate\Support\Collection<int, CulturalOccurrence> $lockedOccurrences */
            $lockedOccurrences = CulturalOccurrence::query()
                ->where('event_entry_id', $locked->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $locked->status = CulturalEventEntry::STATUS_CANCELLED;
            $locked->cancellation_reason = $reason;
            $locked->last_modified_by = $actor->id;
            $locked->featured = false;
            $locked->save();

            $obsoleteProposalCovers = app(EventChangeProposalLifecycle::class)
                ->markLockedProposalsInoperableForCancelledEvent(
                    $lockedProposals,
                    $locked->cover_media_id !== null ? (int) $locked->cover_media_id : null,
                );

            foreach ($lockedOccurrences as $occurrence) {
                if (! in_array($occurrence->status, [
                    CulturalOccurrence::STATUS_PLANNED,
                    CulturalOccurrence::STATUS_POSTPONED,
                ], true)) {
                    continue;
                }

                $occurrence->status = CulturalOccurrence::STATUS_CANCELLED;
                \App\Services\CulturalEventDomain\OccurrenceLifecycleFingerprint::bump($occurrence);
                $occurrence->save();
            }

            $cancelled = $locked->fresh(['occurrences']);
            $this->priorityChangeRecorder->recordEventCancelled($cancelled);
            $this->featuredQueueService->reconcileAndFillLocked();

            return $cancelled;
        });
    }

    /**
     * Pokušaj republish-a — uvijek odbijen na domenskom nivou.
     */
    public function republish(CulturalEventEntry $entry, User $actor): never
    {
        throw new CulturalEventDomainException(
            'Prelaz Otkazan → Objavljen nije dozvoljen (terminalni status; nema republish).'
        );
    }

    /**
     * Sistemsko arhiviranje: Objavljen|Otkazan → Arhiviran kada nema otvorenih održavanja.
     * G2: transakcija + lockForUpdate + ponovna provjera predikata nad zaključanim stanjem.
     * Lock order: Event → Occurrence-i (id ASC). Bez Proposal (arhiva ih ne dira).
     * Sistemska tranzicija: `last_modified_by` se ne mijenja (nema sistemskog User naloga).
     */
    public function archiveIfEligible(CulturalEventEntry $entry): CulturalEventEntry
    {
        $archived = $this->featuredLimitGuard->synchronized(function () use ($entry) {
            return $this->archiveIfEligibleLocked($entry);
        });

        $this->activityEmitter->emitSystem(
            CulturalActivityCatalog::EV_18,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_18, (int) $archived->id),
            (int) $archived->id,
            $archived->updated_at ?? now(),
            ['entry_id' => (int) $archived->id],
            $archived->organizer_id !== null ? (int) $archived->organizer_id : null,
        );

        return $archived;
    }

    private function archiveIfEligibleLocked(CulturalEventEntry $entry): CulturalEventEntry
    {
        return DB::transaction(function () use ($entry) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [
                CulturalEventEntry::STATUS_PUBLISHED,
                CulturalEventEntry::STATUS_CANCELLED,
            ], true)) {
                throw new CulturalEventDomainException(
                    'Arhiviranje je dozvoljeno samo iz statusa Objavljen ili Otkazan.'
                );
            }

            $lockedOccurrences = CulturalOccurrence::query()
                ->where('event_entry_id', $locked->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $hasOpen = $lockedOccurrences->contains(function (CulturalOccurrence $occurrence): bool {
                return in_array($occurrence->status, [
                    CulturalOccurrence::STATUS_PLANNED,
                    CulturalOccurrence::STATUS_POSTPONED,
                ], true);
            });

            if ($hasOpen) {
                throw new CulturalEventDomainException(
                    'Događaj se ne može arhivirati dok postoji Održavanje u statusu Planiran ili Odgođen.'
                );
            }

            // 6A-09 / PO-6A09-02: sačuvaj izvorni javni status prije promjene.
            $locked->archived_from_status = $locked->status;
            $locked->status = CulturalEventEntry::STATUS_ARCHIVED;
            $locked->featured = false;
            $locked->save();
            $this->featuredQueueService->reconcileAndFillLocked();

            return $locked->fresh(['occurrences']);
        });
    }

    /**
     * Generički prelaz sa validacijom dozvoljenog skupa (za testove invalidnih vrijednosti).
     */
    public function transitionTo(
        CulturalEventEntry $entry,
        string $target,
        User $actor,
        ?string $returnReason = null,
    ): CulturalEventEntry {
        if (! in_array($target, CulturalEventEntry::STATUSES, true)) {
            throw new CulturalEventDomainException('Nepoznat status Događaja: '.$target);
        }

        if ($entry->status === CulturalEventEntry::STATUS_CANCELLED
            && $target === CulturalEventEntry::STATUS_PUBLISHED) {
            $this->republish($entry, $actor);
        }

        if ($target === CulturalEventEntry::STATUS_PENDING_APPROVAL) {
            return $this->submitForApproval($entry, $actor);
        }

        if ($target === CulturalEventEntry::STATUS_PUBLISHED
            && $entry->status === CulturalEventEntry::STATUS_DRAFT) {
            return $this->publishDirectly($entry, $actor);
        }

        if ($target === CulturalEventEntry::STATUS_PUBLISHED
            && $entry->status === CulturalEventEntry::STATUS_PENDING_APPROVAL) {
            return $this->approve($entry, $actor);
        }

        if ($target === CulturalEventEntry::STATUS_DRAFT
            && $entry->status === CulturalEventEntry::STATUS_PENDING_APPROVAL) {
            return $this->returnToDraft($entry, $actor, (string) $returnReason);
        }

        if ($target === CulturalEventEntry::STATUS_CANCELLED) {
            return $this->cancel($entry, $actor, (string) $returnReason);
        }

        if ($target === CulturalEventEntry::STATUS_ARCHIVED) {
            return $this->archiveIfEligible($entry);
        }

        $this->assertTransition($entry, $target);

        return $this->apply($entry, $target, $actor);
    }

    private function assertTransition(CulturalEventEntry $entry, string $target): void
    {
        if (! $entry->canTransitionTo($target)) {
            throw new CulturalEventDomainException(sprintf(
                'Prelaz %s → %s nije dozvoljen.',
                $entry->statusLabel(),
                CulturalEventEntry::STATUS_LABELS[$target] ?? $target
            ));
        }
    }

    private function assertIsDraftForDirectPublish(CulturalEventEntry $entry): void
    {
        if (! $entry->isDraft()) {
            throw new CulturalEventDomainException(sprintf(
                'Direktna objava je dozvoljena samo iz statusa Nacrt (trenutno: %s).',
                $entry->statusLabel()
            ));
        }

        $this->assertTransition($entry, CulturalEventEntry::STATUS_PUBLISHED);
    }

    /**
     * KK-AUTH-EDITOR-SUBMIT: slanje na odobrenje smije samo Moderator
     * sa aktivnim ovlašćenjem za organizatora događaja. Sesijski kontekst se ne koristi.
     */
    private function assertActorMaySubmitForApproval(CulturalEventEntry $entry, User $actor): void
    {
        if ($entry->organizer_id === null) {
            throw new CulturalEventDomainException(
                'Događaj bez Organizatora ne šalje se na odobrenje; koristite direktnu objavu.'
            );
        }

        $organizer = $entry->relationLoaded('organizer')
            ? $entry->organizer
            : CulturalOrganizer::query()->find($entry->organizer_id);

        if ($organizer === null || ! CulturalPortalAccess::canModerateOrganizer($actor, $organizer)) {
            throw new CulturalEventDomainException(
                'Samo Moderator sa aktivnim ovlašćenjem za organizatora može poslati događaj na odobrenje.'
            );
        }
    }

    /**
     * Publish/submit gate (TS-003): naslov, aktivna kategorija, aktivan Org ako postoji, ≥1 održavanje.
     */
    public function assertReadyForPublishGate(CulturalEventEntry $entry): void
    {
        $naslov = trim((string) $entry->naslov);
        if ($naslov === '') {
            throw new CulturalEventDomainException('Naslov je obavezan za slanje/objavu.');
        }

        if ($entry->category_id === null) {
            throw new CulturalEventDomainException('Primarna kategorija je obavezna za slanje/objavu.');
        }

        $category = CulturalCategory::query()->find($entry->category_id);
        if ($category === null || ! $category->isActive()) {
            throw new CulturalEventDomainException(
                'Za slanje/objavu je potrebna aktivna Kategorija.'
            );
        }

        if ($entry->organizer_id !== null) {
            $organizer = CulturalOrganizer::query()->find($entry->organizer_id);
            if ($organizer === null || ! $organizer->isActive()) {
                throw new CulturalEventDomainException(
                    'Za slanje/objavu Organizator mora biti aktivan.'
                );
            }
        }

        if ($entry->occurrences()->count() < 1) {
            throw new CulturalEventDomainException(
                'Za slanje/objavu je potrebno najmanje jedno Održavanje.'
            );
        }
    }

    private function publishLocked(
        CulturalEventEntry $entry,
        User $actor,
        string $requiredStatus,
        bool $publishWithoutFeaturing,
    ): CulturalEventEntry {
        $write = function () use ($entry, $actor, $requiredStatus, $publishWithoutFeaturing) {
            return DB::transaction(function () use ($entry, $actor, $requiredStatus, $publishWithoutFeaturing) {
                [$expectedManifestationId, $lockedManifestation] = $this->lockLinkedManifestation($entry);

                /** @var CulturalEventEntry $locked */
                $locked = CulturalEventEntry::query()
                    ->whereKey($entry->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->assertPublishAllowedForLinkedManifestation($locked, $expectedManifestationId, $lockedManifestation);

                if ($locked->status !== $requiredStatus) {
                    throw new CulturalEventDomainException(
                        'Objava nije dozvoljena iz trenutnog statusa događaja.'
                    );
                }

                $this->lockOccurrencesOf($locked);
                $locked->load('occurrences');

                if ($requiredStatus === CulturalEventEntry::STATUS_DRAFT) {
                    $this->assertIsDraftForDirectPublish($locked);
                    if ($locked->organizer_id !== null) {
                        throw new CulturalEventDomainException(
                            'Direktna objava dozvoljena je samo Događaju bez Organizatora.'
                        );
                    }
                } else {
                    $this->assertTransition($locked, CulturalEventEntry::STATUS_PUBLISHED);
                    if (! $this->rejectionEligibility->canApprove($locked)) {
                        throw new CulturalEventDomainException(
                            'Događaj podoban za odbijanje ili bez održavanja ne može se odobriti.'
                        );
                    }
                }

                $this->assertReadyForPublishGate($locked);

                if ($requiredStatus === CulturalEventEntry::STATUS_DRAFT) {
                    $this->expiryGuard->assertHasPublishableOccurrence($locked);
                }

                $locked->status = CulturalEventEntry::STATUS_PUBLISHED;
                $locked->last_modified_by = $actor->id;
                if ($locked->first_submitted_at === null) {
                    $locked->first_submitted_at = now();
                }
                $this->stampFirstPublishedAt($locked);
                $locked->save();
                $locked->load('occurrences');

                $this->featuredQueueService->applyPublishFeaturingLocked($locked, $actor, $publishWithoutFeaturing);

                return $locked->fresh(['featuredQueueEntry']);
            });
        };

        return $this->featuredLimitGuard->synchronized($write);
    }

    /**
     * @param  array{accept: bool, desired: bool}|null  $proposalDecision
     */
    private function applyPendingProposalDecisionLocked(
        CulturalEventEntry $locked,
        User $actor,
        bool $publishWithoutFeaturing,
        ?bool $approveWithFeaturing,
        ?array &$proposalDecision,
    ): bool {
        if (! $locked->featuredProposalIsPending()) {
            return $publishWithoutFeaturing;
        }

        if ($approveWithFeaturing === null) {
            if ($publishWithoutFeaturing) {
                $approveWithFeaturing = false;
            } else {
                throw new CulturalEventDomainException(
                    'Prije odobrenja odlučite o predlogu isticanja: odobrite sa isticanjem ili bez isticanja.'
                );
            }
        } elseif ($approveWithFeaturing && $publishWithoutFeaturing) {
            throw new CulturalEventDomainException(
                'Odobrenje sa isticanjem i objava bez isticanja ne mogu se izvršiti zajedno.'
            );
        } elseif (! $approveWithFeaturing) {
            $publishWithoutFeaturing = true;
        } else {
            $publishWithoutFeaturing = false;
        }

        $desired = (bool) $locked->featured_proposal_desired;
        $acceptProposal = $desired === $approveWithFeaturing;
        $this->featuredProposalService->applyDecisionLocked($locked, $actor, $acceptProposal);
        $proposalDecision = [
            'accept' => $acceptProposal,
            'desired' => $desired,
        ];

        return $publishWithoutFeaturing || ! $approveWithFeaturing;
    }

    private function stampFirstPublishedAt(CulturalEventEntry $entry): void
    {
        if ($entry->first_published_at === null) {
            $entry->first_published_at = now();
        }
    }

    public const ARCHIVED_MANIFESTATION_PUBLISH_MESSAGE = 'Događaj povezan sa arhiviranom manifestacijom ne može biti objavljen dok Urednik ne riješi tu vezu.';

    /**
     * @return array{0: ?int, 1: ?\App\Models\CulturalManifestation}
     */
    private function lockLinkedManifestation(CulturalEventEntry $entry): array
    {
        $peek = CulturalEventEntry::query()->whereKey($entry->id)->first();
        $manifestationId = $peek?->manifestation_id !== null ? (int) $peek->manifestation_id : null;
        $lockedManifestation = null;
        if ($manifestationId !== null) {
            $lockedManifestation = $this->periodConsistency->lockManifestationById($manifestationId);
        }

        return [$manifestationId, $lockedManifestation];
    }

    private function assertPublishAllowedForLinkedManifestation(
        CulturalEventEntry $locked,
        ?int $expectedManifestationId,
        ?\App\Models\CulturalManifestation $lockedManifestation,
    ): void {
        $actual = $locked->manifestation_id !== null ? (int) $locked->manifestation_id : null;
        if ($actual !== $expectedManifestationId) {
            throw new CulturalEventDomainException(ManifestationPeriodConsistency::MEMBERSHIP_CHANGED);
        }

        if ($actual === null) {
            return;
        }

        if ($lockedManifestation !== null && $lockedManifestation->isArchived()) {
            throw new CulturalEventDomainException(self::ARCHIVED_MANIFESTATION_PUBLISH_MESSAGE);
        }
    }

    private function lockOccurrencesOf(CulturalEventEntry $entry): void
    {
        CulturalOccurrence::query()
            ->where('event_entry_id', $entry->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function apply(
        CulturalEventEntry $entry,
        string $status,
        User $actor,
        bool $markSubmitted = false,
        ?\Carbon\CarbonInterface &$persistAt = null,
    ): CulturalEventEntry {
        return DB::transaction(function () use ($entry, $status, $actor, $markSubmitted, &$persistAt) {
            $entry->status = $status;
            $entry->last_modified_by = $actor->id;

            if ($markSubmitted && $entry->first_submitted_at === null) {
                $entry->first_submitted_at = now();
            }

            if ($status === CulturalEventEntry::STATUS_PUBLISHED) {
                $this->stampFirstPublishedAt($entry);
            }

            $entry->save();
            $persistAt = $entry->updated_at?->copy() ?? now();

            return $entry->fresh();
        });
    }
}
