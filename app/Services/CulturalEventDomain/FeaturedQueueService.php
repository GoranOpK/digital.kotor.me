<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalFeaturedQueueEntry;
use App\Models\CulturalOccurrence;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEmitter;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\CulturalCalendar\CulturalPublicCardOccurrenceCriteria;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * CR-020 — red čekanja i dinamički prioritet isticanja.
 * featured ostaje jedini izvor stvarnog javnog isticanja.
 * Originalna urednička odluka čuva se u featured_approved_at / featured_approved_by.
 */
final class FeaturedQueueService
{
    public function __construct(
        private readonly FeaturedLimitGuard $limitGuard,
        private readonly CulturalActivityEmitter $activityEmitter,
    ) {}

    public function applyEditorFeaturingDecision(
        CulturalEventEntry $entry,
        ?User $actor,
        bool $wantsFeatured,
    ): CulturalEventEntry {
        return $this->limitGuard->synchronized(function () use ($entry, $actor, $wantsFeatured) {
            return $this->applyEditorFeaturingDecisionLocked($entry, $actor, $wantsFeatured);
        });
    }

    public function applyEditorFeaturingDecisionLocked(
        CulturalEventEntry $entry,
        ?User $actor,
        bool $wantsFeatured,
    ): CulturalEventEntry {
        /** @var CulturalEventEntry $locked */
        $locked = CulturalEventEntry::query()
            ->whereKey($entry->id)
            ->lockForUpdate()
            ->firstOrFail();
        $locked->load(['occurrences', 'featuredQueueEntry']);

        if (! $locked->isDraft() && ! $locked->isPendingApproval()) {
            $this->reconcileIneligibleLocked();
        }

        if (! $wantsFeatured) {
            $this->clearFeaturingLocked($locked, $actor, editorRemoval: true);
            $this->rerankApprovedFeaturingLocked();

            return $locked->fresh(['occurrences', 'featuredQueueEntry']);
        }

        if ($locked->isDraft() || $locked->isPendingApproval()) {
            $this->dequeueLocked($locked, $actor, CulturalActivityCatalog::EV_28, emit: false);
            $this->stampApprovalLocked($locked, $actor);
            $locked->featured = true;
            if ($actor !== null) {
                $locked->last_modified_by = $actor->id;
            }
            $locked->save();

            return $locked->fresh(['occurrences', 'featuredQueueEntry']);
        }

        if (! $locked->isPublished()) {
            throw new CulturalEventDomainException(
                'Isticanje nije dostupno za otkazan, odbijen ili arhiviran događaj.'
            );
        }

        if (! $locked->isPubliclyFeatureEligible()) {
            throw new CulturalEventDomainException(
                'Istaknut može biti samo objavljen događaj sa neisteklim planiranim održavanjem.'
            );
        }

        $this->stampApprovalLocked($locked, $actor);
        if ($actor !== null) {
            $locked->last_modified_by = $actor->id;
        }
        $locked->save();
        $this->rerankApprovedFeaturingLocked($actor, (int) $locked->id);

        return $locked->fresh(['occurrences', 'featuredQueueEntry']);
    }

    public function applyPublishFeaturingLocked(
        CulturalEventEntry $locked,
        ?User $actor,
        bool $publishWithoutFeaturing,
    ): void {
        $this->reconcileIneligibleLocked();

        if ($publishWithoutFeaturing || (! (bool) $locked->featured && ! $locked->hasFeaturingApproval())) {
            $this->clearApprovalLocked($locked);
            $locked->featured = false;
            $locked->save();
            $this->dequeueLocked($locked, $actor, CulturalActivityCatalog::EV_28, emit: false);
            $this->rerankApprovedFeaturingLocked();

            return;
        }

        $this->stampApprovalLocked($locked, $actor);
        $locked->featured = false;
        $locked->save();

        if (! $locked->isPubliclyFeatureEligible()) {
            $this->clearApprovalLocked($locked);
            $locked->save();
            $this->dequeueLocked($locked, $actor, CulturalActivityCatalog::EV_30, emit: false);
            $this->rerankApprovedFeaturingLocked();

            return;
        }

        $this->rerankApprovedFeaturingLocked($actor, (int) $locked->id);
    }

    public function removeFromQueue(CulturalEventEntry $entry, User $actor): CulturalEventEntry
    {
        return $this->limitGuard->synchronized(function () use ($entry, $actor) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isQueuedForFeaturing()) {
                throw new CulturalEventDomainException('Događaj nije u redu čekanja za isticanje.');
            }

            $this->dequeueLocked($locked, $actor, CulturalActivityCatalog::EV_28, emit: true);
            $this->clearApprovalLocked($locked);
            $locked->featured = false;
            $locked->last_modified_by = $actor->id;
            $locked->save();
            $this->rerankApprovedFeaturingLocked();

            return $locked->fresh(['occurrences', 'featuredQueueEntry']);
        });
    }

    public function reconcileAndFill(): void
    {
        $this->limitGuard->synchronized(function (): void {
            $this->reconcileAndFillLocked();
        });
    }

    public function reconcileAndFillLocked(): void
    {
        $this->reconcileIneligibleLocked();
        $this->rerankApprovedFeaturingLocked();
    }

    public function stampApprovalLocked(CulturalEventEntry $entry, ?User $actor): void
    {
        if ($entry->featured_approved_at !== null) {
            return;
        }

        $entry->featured_approved_at = now();
        $entry->featured_approved_by = $actor?->id;
    }

    public function clearApprovalLocked(CulturalEventEntry $entry): void
    {
        $entry->featured_approved_at = null;
        $entry->featured_approved_by = null;
    }

    /**
     * @return Collection<int, array{position: int, entry: CulturalEventEntry, next: ?CulturalOccurrence, queued_at: mixed}>
     */
    public function rankedQueue(): Collection
    {
        $rows = CulturalFeaturedQueueEntry::query()
            ->with(['eventEntry.occurrences'])
            ->get();

        return $this->sortQueueRows($rows)
            ->values()
            ->map(function (CulturalFeaturedQueueEntry $row, int $index) {
                $entry = $row->eventEntry;

                return [
                    'position' => $index + 1,
                    'entry' => $entry,
                    'next' => $entry !== null ? $this->nextRelevantOccurrence($entry) : null,
                    'queued_at' => $row->queued_at,
                ];
            })
            ->filter(fn (array $row) => $row['entry'] !== null)
            ->values();
    }

    public function nextRelevantOccurrence(CulturalEventEntry $entry): ?CulturalOccurrence
    {
        $occurrences = $entry->relationLoaded('occurrences')
            ? $entry->occurrences
            : $entry->occurrences()->get();

        return CulturalPublicCardOccurrenceCriteria::filterAndSortCollection($occurrences)->first();
    }

    private function reconcileIneligibleLocked(): void
    {
        $featured = $this->lockEntriesByIds(
            CulturalEventEntry::query()
                ->where('status', CulturalEventEntry::STATUS_PUBLISHED)
                ->where('featured', true)
                ->orderBy('id')
                ->pluck('id'),
            ['occurrences', 'featuredQueueEntry'],
        );

        foreach ($featured as $entry) {
            if ($entry->isPubliclyFeatureEligible()) {
                $this->dequeueLocked($entry, null, CulturalActivityCatalog::EV_28, emit: false);

                continue;
            }

            $this->clearApprovalLocked($entry);
            $entry->featured = false;
            $entry->save();
            $this->dequeueLocked($entry, null, CulturalActivityCatalog::EV_30, emit: true);
            $this->emitSystem(CulturalActivityCatalog::EV_30, $entry);
        }

        $queuedIds = CulturalFeaturedQueueEntry::query()
            ->orderBy('event_entry_id')
            ->pluck('id');
        $queued = $queuedIds->isEmpty()
            ? collect()
            : CulturalFeaturedQueueEntry::query()
                ->with(['eventEntry.occurrences'])
                ->whereIn('id', $queuedIds)
                ->orderBy('event_entry_id')
                ->lockForUpdate()
                ->get();

        foreach ($queued as $row) {
            $entry = $row->eventEntry;
            if ($entry === null) {
                $row->delete();

                continue;
            }

            if ($entry->featured || ! $entry->isPublished() || ! $entry->isPubliclyFeatureEligible()) {
                $this->clearApprovalLocked($entry);
                $entry->save();
                $this->dequeueLocked($entry, null, CulturalActivityCatalog::EV_30, emit: true);
            }
        }

        $orphans = $this->lockEntriesByIds(
            CulturalEventEntry::query()
                ->where('featured', true)
                ->whereNotIn('status', [
                    CulturalEventEntry::STATUS_PUBLISHED,
                    CulturalEventEntry::STATUS_DRAFT,
                    CulturalEventEntry::STATUS_PENDING_APPROVAL,
                ])
                ->orderBy('id')
                ->pluck('id'),
        );

        foreach ($orphans as $entry) {

            $this->clearApprovalLocked($entry);
            $entry->featured = false;
            $entry->save();
            $this->dequeueLocked($entry, null, CulturalActivityCatalog::EV_30, emit: true);
        }

        $staleApprovals = $this->lockEntriesByIds(
            CulturalEventEntry::query()
                ->whereNotNull('featured_approved_at')
                ->where('featured', false)
                ->whereDoesntHave('featuredQueueEntry')
                ->whereNotIn('status', [
                    CulturalEventEntry::STATUS_DRAFT,
                    CulturalEventEntry::STATUS_PENDING_APPROVAL,
                ])
                ->orderBy('id')
                ->pluck('id'),
        );

        foreach ($staleApprovals as $entry) {
            $this->clearApprovalLocked($entry);
            $entry->save();
        }
    }

    private function rerankApprovedFeaturingLocked(?User $actor = null, ?int $newDecisionEntryId = null): void
    {
        $candidateIds = CulturalEventEntry::query()
            ->where('status', CulturalEventEntry::STATUS_PUBLISHED)
            ->whereNotNull('featured_approved_at')
            ->orderBy('id')
            ->pluck('id');

        $candidates = $this->lockEntriesByIds($candidateIds, ['occurrences', 'featuredQueueEntry'])
            ->filter(fn (CulturalEventEntry $entry) => $entry->isPubliclyFeatureEligible())
            ->values();

        $ranked = $this->sortCandidates($candidates);
        $featuredIds = $ranked->take(CulturalEventEntry::MAX_FEATURED)->pluck('id')->all();

        foreach ($ranked as $entry) {
            $shouldFeature = in_array((int) $entry->id, $featuredIds, true);
            $wasFeatured = (bool) $entry->featured;
            $wasQueued = $entry->isQueuedForFeaturing();

            if ($shouldFeature) {
                if ($wasQueued) {
                    $this->dequeueLocked($entry, null, CulturalActivityCatalog::EV_29, emit: false);
                }
                if (! $wasFeatured) {
                    $entry->featured = true;
                    $entry->save();
                    if ($wasQueued) {
                        $this->emitSystem(CulturalActivityCatalog::EV_29, $entry);
                    }
                }

                continue;
            }

            if ($wasFeatured) {
                $entry->featured = false;
                $entry->save();
                $this->enqueuePreservingDecisionLocked($entry, emitEnter: false);
                $this->emitSystem(CulturalActivityCatalog::EV_31, $entry);

                continue;
            }

            if (! $wasQueued) {
                $enterActor = $newDecisionEntryId !== null && (int) $entry->id === $newDecisionEntryId
                    ? $actor
                    : null;
                $this->enqueuePreservingDecisionLocked($entry, emitEnter: true, actor: $enterActor);
            }
        }

        $this->assertNoDualMembershipLocked();
        if (CulturalEventEntry::currentPubliclyFeaturedCount() > CulturalEventEntry::MAX_FEATURED) {
            throw new CulturalEventDomainException(
                'Najviše tri događaja mogu biti istaknuta istovremeno.'
            );
        }
    }

    /**
     * @param  Collection<int, CulturalEventEntry>  $candidates
     * @return Collection<int, CulturalEventEntry>
     */
    private function sortCandidates(Collection $candidates): Collection
    {
        return $candidates->sort(function (CulturalEventEntry $a, CulturalEventEntry $b): int {
            return $this->compareCandidates($a, $b);
        })->values();
    }

    private function compareCandidates(CulturalEventEntry $a, CulturalEventEntry $b): int
    {
        $nextA = $this->nextRelevantOccurrence($a);
        $nextB = $this->nextRelevantOccurrence($b);

        $dateCmp = strcmp($this->occurrenceDateKey($nextA), $this->occurrenceDateKey($nextB));
        if ($dateCmp !== 0) {
            return $dateCmp;
        }

        $timeCmp = strcmp($this->occurrenceTimeKey($nextA), $this->occurrenceTimeKey($nextB));
        if ($timeCmp !== 0) {
            return $timeCmp;
        }

        $approvedCmp = ($a->featured_approved_at?->getTimestamp() ?? 0) <=> ($b->featured_approved_at?->getTimestamp() ?? 0);
        if ($approvedCmp !== 0) {
            return $approvedCmp;
        }

        return ((int) $a->id) <=> ((int) $b->id);
    }

    private function enqueuePreservingDecisionLocked(
        CulturalEventEntry $entry,
        bool $emitEnter,
        ?User $actor = null,
    ): void {
        $existing = CulturalFeaturedQueueEntry::query()
            ->where('event_entry_id', $entry->id)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            return;
        }

        $queuedAt = $entry->featured_approved_at ?? now();
        CulturalFeaturedQueueEntry::query()->create([
            'event_entry_id' => $entry->id,
            'queued_at' => $queuedAt,
            'queued_by' => $entry->featured_approved_by,
        ]);

        if ($emitEnter) {
            $this->emitUserOrSystem(
                CulturalActivityCatalog::EV_27,
                $entry,
                $actor,
                $queuedAt,
            );
        }
    }

    private function dequeueLocked(
        CulturalEventEntry $entry,
        ?User $actor,
        string $catalogId,
        bool $emit,
    ): void {
        $deleted = CulturalFeaturedQueueEntry::query()
            ->where('event_entry_id', $entry->id)
            ->delete();

        if ($deleted > 0 && $emit) {
            $this->emitUserOrSystem($catalogId, $entry, $actor, now());
        }
    }

    private function clearFeaturingLocked(CulturalEventEntry $entry, ?User $actor, bool $editorRemoval): void
    {
        $wasQueued = $entry->isQueuedForFeaturing();

        $this->clearApprovalLocked($entry);
        $entry->featured = false;
        if ($actor !== null) {
            $entry->last_modified_by = $actor->id;
        }
        $entry->save();

        if ($wasQueued) {
            $this->dequeueLocked(
                $entry,
                $actor,
                $editorRemoval ? CulturalActivityCatalog::EV_28 : CulturalActivityCatalog::EV_30,
                emit: true,
            );
        }
    }

    /**
     * @param  Collection<int, CulturalFeaturedQueueEntry>  $rows
     * @return Collection<int, CulturalFeaturedQueueEntry>
     */
    private function sortQueueRows(Collection $rows): Collection
    {
        return $rows->sort(function (CulturalFeaturedQueueEntry $a, CulturalFeaturedQueueEntry $b): int {
            $entryA = $a->eventEntry;
            $entryB = $b->eventEntry;
            if ($entryA === null || $entryB === null) {
                return ((int) $a->event_entry_id) <=> ((int) $b->event_entry_id);
            }

            return $this->compareCandidates($entryA, $entryB);
        })->values();
    }

    private function assertNoDualMembershipLocked(): void
    {
        $dual = CulturalEventEntry::query()
            ->where('featured', true)
            ->whereHas('featuredQueueEntry')
            ->exists();

        if ($dual) {
            throw new CulturalEventDomainException(
                'Događaj ne može istovremeno biti istaknut i u redu čekanja.'
            );
        }
    }

    /**
     * @param  Collection<int, mixed>|list<int>  $ids
     * @param  list<string>  $with
     * @return Collection<int, CulturalEventEntry>
     */
    private function lockEntriesByIds(Collection|array $ids, array $with = []): Collection
    {
        $ids = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()->sort()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $query = CulturalEventEntry::query()
            ->whereIn('id', $ids->all())
            ->orderBy('id')
            ->lockForUpdate();

        if ($with !== []) {
            $query->with($with);
        }

        return $query->get();
    }

    private function occurrenceDateKey(?CulturalOccurrence $occurrence): string
    {
        if ($occurrence === null) {
            return '9999-12-31';
        }

        $datum = $occurrence->datum;

        return $datum instanceof CarbonInterface
            ? $datum->format('Y-m-d')
            : (string) $datum;
    }

    private function occurrenceTimeKey(?CulturalOccurrence $occurrence): string
    {
        if ($occurrence === null) {
            return '23:59:59';
        }

        $raw = trim((string) ($occurrence->vrijeme_od ?? ''));

        return $raw !== '' ? $raw : '00:00:00';
    }

    private function emitSystem(string $catalogId, CulturalEventEntry $entry): void
    {
        $this->activityEmitter->emitSystem(
            $catalogId,
            CulturalActivityEventId::repeatable(
                $catalogId,
                (int) $entry->id,
                ['entry_id' => (int) $entry->id],
                $entry->updated_at ?? now()
            ),
            (int) $entry->id,
            $entry->updated_at ?? now(),
            ['entry_id' => (int) $entry->id],
            $entry->organizer_id !== null ? (int) $entry->organizer_id : null,
        );
    }

    private function emitUserOrSystem(
        string $catalogId,
        CulturalEventEntry $entry,
        ?User $actor,
        mixed $persistAt,
    ): void {
        $eventId = CulturalActivityEventId::repeatable(
            $catalogId,
            (int) $entry->id,
            ['entry_id' => (int) $entry->id],
            $persistAt
        );

        if ($actor !== null) {
            $this->activityEmitter->emitUser(
                $catalogId,
                $eventId,
                $actor,
                (int) $entry->id,
                $persistAt,
                ['entry_id' => (int) $entry->id],
                $entry->organizer_id !== null ? (int) $entry->organizer_id : null,
            );

            return;
        }

        $this->activityEmitter->emitSystem(
            $catalogId,
            $eventId,
            (int) $entry->id,
            $persistAt,
            ['entry_id' => (int) $entry->id],
            $entry->organizer_id !== null ? (int) $entry->organizer_id : null,
        );
    }
}
