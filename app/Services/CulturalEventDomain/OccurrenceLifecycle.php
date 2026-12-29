<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Models\User;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEmitter;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\Newsletter\NewsletterPriorityChangeRecorder;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Lifecycle Održavanja (TS-004). Ne mijenja status Događaja (BR-134).
 * Lock order statusnih akcija: Event → Occurrence (bez Proposal).
 */
final class OccurrenceLifecycle
{
    public function __construct(
        private readonly OccurrenceWriter $writer,
        private readonly NewsletterPriorityChangeRecorder $priorityChangeRecorder,
        private readonly CulturalActivityEmitter $activityEmitter,
        private readonly ManifestationPeriodConsistency $periodConsistency,
        private readonly FeaturedLimitGuard $featuredLimitGuard,
        private readonly FeaturedQueueService $featuredQueueService,
    ) {}

    public function postpone(
        CulturalOccurrence $occurrence,
        ?string $reason = null,
        ?User $actor = null,
        ?array $expectedState = null,
    ): CulturalOccurrence {
        $reason = $this->normalizeOptionalReason($reason);

        $persistAt = now();
        $updated = $this->withLockedOccurrence(
            $occurrence,
            CulturalOccurrence::STATUS_POSTPONED,
            function (CulturalOccurrence $locked) use ($reason, &$persistAt): CulturalOccurrence {
                $locked->status = CulturalOccurrence::STATUS_POSTPONED;
                $locked->postponement_reason = $reason;
                OccurrenceLifecycleFingerprint::bump($locked);
                $locked->save();
                $persistAt = $locked->updated_at?->copy() ?? now();

                $fresh = $locked->fresh(['eventEntry']);
                $this->priorityChangeRecorder->recordPostponed($fresh);

                return $fresh;
            },
            $expectedState,
        );

        if ($actor !== null) {
            $this->emitOccurrenceUser($updated, $actor, CulturalActivityCatalog::EV_11, $persistAt);
        }

        return $updated;
    }

    /**
     * CR-010: odgađanje sa novim terminom na istom zapisu, jedna transakcija, krajnji status Planiran.
     *
     * @param  array{
     *     datum: string|\DateTimeInterface,
     *     vrijeme_od?: ?string,
     *     vrijeme_do?: ?string,
     *     cjelodnevno?: bool,
     *     location_id?: ?int,
     *     location_manual_name?: ?string
     * }  $newTermin
     * @param  array<string, mixed>|null  $expectedState
     */
    public function postponeWithNewTermin(
        CulturalOccurrence $occurrence,
        array $newTermin,
        ?string $reason = null,
        ?User $actor = null,
        ?array $expectedState = null,
    ): CulturalOccurrence {
        $reason = $this->normalizeOptionalReason($reason);

        return $this->rescheduleSameRecord(
            $occurrence,
            $newTermin,
            $reason,
            $actor,
            $expectedState,
            emitPostpone: true,
        );
    }

    /**
     * Odgođen → Planiran uz novi termin i lokaciju (isti zapis).
     *
     * @param  array{
     *     datum: string|\DateTimeInterface,
     *     vrijeme_od?: ?string,
     *     vrijeme_do?: ?string,
     *     cjelodnevno?: bool
     * }  $newTermin
     */
    public function resumeWithNewTermin(
        CulturalOccurrence $occurrence,
        array $newTermin,
        ?User $actor = null,
        ?array $expectedState = null,
    ): CulturalOccurrence {
        return $this->rescheduleSameRecord(
            $occurrence,
            $newTermin,
            null,
            $actor,
            $expectedState,
            emitPostpone: false,
        );
    }

    public function cancel(CulturalOccurrence $occurrence, ?string $reason = null, ?User $actor = null): CulturalOccurrence
    {
        $reason = $this->normalizeOptionalReason($reason);

        $updated = $this->withLockedOccurrence(
            $occurrence,
            CulturalOccurrence::STATUS_CANCELLED,
            function (CulturalOccurrence $locked) use ($reason): CulturalOccurrence {
                $locked->status = CulturalOccurrence::STATUS_CANCELLED;
                $locked->cancellation_reason = $reason;
                OccurrenceLifecycleFingerprint::bump($locked);
                $locked->save();

                $fresh = $locked->fresh(['eventEntry']);
                $this->priorityChangeRecorder->recordOccurrenceCancelled($fresh);

                return $fresh;
            }
        );

        if ($actor !== null) {
            $this->emitOccurrenceUser($updated, $actor, CulturalActivityCatalog::EV_12);
        }

        return $updated;
    }

    /**
     * Sistem: Planiran → Završen (eksplicitni prelaz; testovi / interni pozivi).
     * Lock order: Event → Occurrence.
     */
    public function markFinished(CulturalOccurrence $occurrence): CulturalOccurrence
    {
        $updated = $this->withLockedOccurrence(
            $occurrence,
            CulturalOccurrence::STATUS_FINISHED,
            function (CulturalOccurrence $locked): CulturalOccurrence {
                if (! $locked->isPlanned()) {
                    throw new CulturalEventDomainException(
                        'Završen je dozvoljen samo iz statusa Planiran (Sistem).'
                    );
                }

                $locked->status = CulturalOccurrence::STATUS_FINISHED;
                OccurrenceLifecycleFingerprint::bump($locked);
                $locked->save();

                return $locked->fresh();
            }
        );

        $this->emitOccurrenceSystem($updated);

        return $updated;
    }

    /**
     * PO-AUTO-02: završi Planirano Održavanje samo ako je i dalje Planiran i isteklo u `$now`.
     * Race-safe: ako je u međuvremenu Odgođen/Otkazan ili Event Otkazan/Arhiviran — bez promjene (null).
     * Lock order: Event → Occurrence.
     */
    public function finishIfExpiredAt(
        CulturalOccurrence $occurrence,
        ?CarbonInterface $now = null,
    ): ?CulturalOccurrence {
        $now ??= now((string) config('app.timezone'));

        $finished = $this->featuredLimitGuard->synchronized(function () use ($occurrence, $now) {
            return $this->finishIfExpiredAtLocked($occurrence, $now);
        });

        if ($finished !== null) {
            $this->emitOccurrenceSystem($finished);
        }

        return $finished;
    }

    private function finishIfExpiredAtLocked(
        CulturalOccurrence $occurrence,
        CarbonInterface $now,
    ): ?CulturalOccurrence {
        return DB::transaction(function () use ($occurrence, $now) {
            /** @var CulturalEventEntry $entry */
            $entry = CulturalEventEntry::query()
                ->whereKey($occurrence->event_entry_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($entry->isCancelled() || $entry->isRejected() || $entry->status === CulturalEventEntry::STATUS_ARCHIVED) {
                return null;
            }

            /** @var CulturalOccurrence $locked */
            $locked = CulturalOccurrence::query()
                ->whereKey($occurrence->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->event_entry_id !== (int) $entry->id) {
                return null;
            }

            if (! $locked->isPlanned()) {
                return null;
            }

            if (! $locked->isExpiredAt($now)) {
                return null;
            }

            $locked->status = CulturalOccurrence::STATUS_FINISHED;
            OccurrenceLifecycleFingerprint::bump($locked);
            $locked->save();
            $this->featuredQueueService->reconcileAndFillLocked();

            return $locked->fresh();
        });
    }

    public function transitionTo(CulturalOccurrence $occurrence, string $target): CulturalOccurrence
    {
        if (! in_array($target, CulturalOccurrence::STATUSES, true)) {
            throw new CulturalEventDomainException('Nepoznat status Održavanja: '.$target);
        }

        return match ($target) {
            CulturalOccurrence::STATUS_POSTPONED => $this->postpone($occurrence),
            CulturalOccurrence::STATUS_CANCELLED => $this->cancel($occurrence),
            CulturalOccurrence::STATUS_FINISHED => $this->markFinished($occurrence),
            CulturalOccurrence::STATUS_PLANNED => throw new CulturalEventDomainException(
                'Povratak u Planiran zahtijeva novi termin (resumeWithNewTermin).'
            ),
            default => throw new CulturalEventDomainException('Nepodržan prelaz.'),
        };
    }

    /**
     * Potvrda: otkaz jednog Održavanja ne mijenja status Događaja.
     *
     * @return array{occurrence: CulturalOccurrence, event_status_before: ?string, event_status_after: ?string}
     */
    public function cancelWithoutAffectingEvent(
        CulturalOccurrence $occurrence,
        ?string $reason = null,
        ?User $actor = null,
    ): array {
        $entry = $occurrence->eventEntry;
        $eventStatusBefore = $entry?->status;

        $updated = $this->cancel($occurrence, $reason, $actor);

        $entry?->refresh();

        return [
            'occurrence' => $updated,
            'event_status_before' => $eventStatusBefore,
            'event_status_after' => $entry?->status,
        ];
    }

    private function normalizeOptionalReason(?string $reason): ?string
    {
        if ($reason === null) {
            return null;
        }

        $trimmed = trim($reason);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  callable(CulturalOccurrence): CulturalOccurrence  $mutator
     */
    /**
     * @param  array<string, mixed>|null  $expectedState
     */
    private function withLockedOccurrence(
        CulturalOccurrence $occurrence,
        string $targetStatus,
        callable $mutator,
        ?array $expectedState = null,
    ): CulturalOccurrence {
        return $this->featuredLimitGuard->synchronized(function () use ($occurrence, $targetStatus, $mutator, $expectedState) {
            return DB::transaction(function () use ($occurrence, $targetStatus, $mutator, $expectedState) {
                /** @var CulturalEventEntry $entry */
                $entry = CulturalEventEntry::query()
                    ->whereKey($occurrence->event_entry_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->assertParentAllowsLifecycleFromEntry($entry);

                /** @var CulturalOccurrence $locked */
                $locked = CulturalOccurrence::query()
                    ->whereKey($occurrence->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $locked->event_entry_id !== (int) $entry->id) {
                    throw new CulturalEventDomainException('Održavanje ne pripada Događaju.');
                }

                $this->assertExpectedState($locked, $expectedState);
                $this->assertTransition($locked, $targetStatus);

                $updated = $mutator($locked);
                $this->featuredQueueService->reconcileAndFillLocked();

                return $updated;
            });
        });
    }

    /**
     * @param  array{
     *     datum: string|\DateTimeInterface,
     *     vrijeme_od?: ?string,
     *     vrijeme_do?: ?string,
     *     cjelodnevno?: bool,
     *     location_id?: ?int,
     *     location_manual_name?: ?string
     * }  $newTermin
     * @param  array<string, mixed>|null  $expectedState
     */
    private function rescheduleSameRecord(
        CulturalOccurrence $occurrence,
        array $newTermin,
        ?string $reason,
        ?User $actor,
        ?array $expectedState,
        bool $emitPostpone,
    ): CulturalOccurrence {
        $persistAt = now();
        $postponeAt = now();
        $locationChanged = false;
        $occurrence->loadMissing('eventEntry');
        $expectedManifestationId = $occurrence->eventEntry?->manifestation_id !== null
            ? (int) $occurrence->eventEntry->manifestation_id
            : null;

        $updated = $this->featuredLimitGuard->synchronized(function () use (
            $occurrence,
            $newTermin,
            $reason,
            $expectedState,
            $expectedManifestationId,
            $emitPostpone,
            &$persistAt,
            &$postponeAt,
            &$locationChanged,
        ) {
            return DB::transaction(function () use (
            $occurrence,
            $newTermin,
            $reason,
            $expectedState,
            $expectedManifestationId,
            $emitPostpone,
            &$persistAt,
            &$postponeAt,
            &$locationChanged,
        ) {
                $this->periodConsistency->lockManifestationById($expectedManifestationId);

                /** @var CulturalEventEntry $entry */
                $entry = CulturalEventEntry::query()
                    ->whereKey($occurrence->event_entry_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->assertParentAllowsLifecycleFromEntry($entry);
                $this->periodConsistency->assertSameManifestation($entry, $expectedManifestationId);

                /** @var CulturalOccurrence $locked */
                $locked = CulturalOccurrence::query()
                    ->whereKey($occurrence->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $locked->event_entry_id !== (int) $entry->id) {
                    throw new CulturalEventDomainException('Održavanje ne pripada Događaju.');
                }

                $this->assertExpectedState($locked, $expectedState);

                if ($emitPostpone) {
                    $this->assertTransition($locked, CulturalOccurrence::STATUS_POSTPONED);
                } else {
                    if ($locked->status !== CulturalOccurrence::STATUS_POSTPONED) {
                        throw new CulturalEventDomainException(sprintf(
                            'Prelaz Održavanja %s → %s nije dozvoljen.',
                            $locked->statusLabel(),
                            CulturalOccurrence::STATUS_LABELS[CulturalOccurrence::STATUS_PLANNED]
                        ));
                    }
                    $this->assertTransition($locked, CulturalOccurrence::STATUS_PLANNED);
                }

                $before = $locked->fresh(['eventEntry', 'location']);
                $locked->setRelation('eventEntry', $entry);

                if ($emitPostpone) {
                    $locked->status = CulturalOccurrence::STATUS_POSTPONED;
                    $locked->postponement_reason = $reason;
                    $locked->save();
                    $postponeAt = $locked->updated_at?->copy() ?? now();
                    $this->priorityChangeRecorder->recordPostponed($locked->fresh(['eventEntry']));
                    $locked->refresh();
                    $locked->setRelation('eventEntry', $entry);
                }

                $this->writer->applyTerminAndLocationFromLifecycle($locked, $newTermin);
                $locked->refresh();
                $locked->status = CulturalOccurrence::STATUS_PLANNED;
                OccurrenceLifecycleFingerprint::bump($locked);
                $locked->save();
                $persistAt = $locked->updated_at?->copy() ?? now();

                $fresh = $locked->fresh(['eventEntry', 'location']);
                $locationChanged = $this->locationChanged($before, $fresh);
                $this->recordRescheduleNewsletter($before, $fresh);
                $this->featuredQueueService->reconcileAndFillLocked();

                return $fresh;
            });
        });

        if ($actor !== null) {
            if ($emitPostpone) {
                $this->emitOccurrenceUser($updated, $actor, CulturalActivityCatalog::EV_11, $postponeAt);
            }
            $this->emitOccurrenceUser($updated, $actor, CulturalActivityCatalog::EV_13, $persistAt);
            if ($locationChanged) {
                $this->emitOccurrenceUser($updated, $actor, CulturalActivityCatalog::EV_14, $persistAt);
            }
        }

        return $updated;
    }

    /**
     * @param  array<string, mixed>|null  $expectedState
     */
    private function assertExpectedState(CulturalOccurrence $locked, ?array $expectedState): void
    {
        if ($expectedState === null) {
            return;
        }

        OccurrenceLifecycleFingerprint::assertMatches($locked, $expectedState);
    }

    private function locationChanged(CulturalOccurrence $before, CulturalOccurrence $after): bool
    {
        return (int) ($before->location_id ?? 0) !== (int) ($after->location_id ?? 0)
            || trim((string) ($before->location_manual_name ?? '')) !== trim((string) ($after->location_manual_name ?? ''));
    }

    private function datetimeChanged(CulturalOccurrence $before, CulturalOccurrence $after): bool
    {
        $beforeDate = $before->datum instanceof \DateTimeInterface ? $before->datum->format('Y-m-d') : (string) $before->datum;
        $afterDate = $after->datum instanceof \DateTimeInterface ? $after->datum->format('Y-m-d') : (string) $after->datum;

        $normalize = static function (mixed $value): string {
            $raw = trim((string) ($value ?? ''));
            if ($raw === '') {
                return '';
            }
            if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $raw, $m) === 1) {
                return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : 0);
            }

            return $raw;
        };

        return $beforeDate !== $afterDate
            || $normalize($before->vrijeme_od) !== $normalize($after->vrijeme_od)
            || $normalize($before->vrijeme_do) !== $normalize($after->vrijeme_do)
            || (bool) $before->cjelodnevno !== (bool) $after->cjelodnevno;
    }

    private function recordRescheduleNewsletter(CulturalOccurrence $before, CulturalOccurrence $after): void
    {
        $datetimeChanged = $this->datetimeChanged($before, $after);
        $locationChanged = $this->locationChanged($before, $after);

        if ($datetimeChanged) {
            $this->priorityChangeRecorder->recordDatetimeChanged($after);

            return;
        }

        if ($locationChanged) {
            $this->priorityChangeRecorder->recordLocationChanged($after);

            return;
        }

        $this->priorityChangeRecorder->supersedePendingOccurrenceChange($after);
    }

    private function assertParentAllowsLifecycleFromEntry(CulturalEventEntry $entry): void
    {
        if ($entry->isCancelled()) {
            throw new CulturalEventDomainException(
                'Otkazan Događaj je istorijski zapis; status Održavanja se ne može mijenjati.'
            );
        }

        if ($entry->status === CulturalEventEntry::STATUS_ARCHIVED) {
            throw new CulturalEventDomainException(
                'Arhiviran Događaj; status Održavanja se ne može mijenjati.'
            );
        }

        if ($entry->isRejected()) {
            throw new CulturalEventDomainException(
                'Odbijen Događaj je istorijski zapis; status Održavanja se ne može mijenjati.'
            );
        }
    }

    private function assertTransition(CulturalOccurrence $occurrence, string $target): void
    {
        if (! $occurrence->canTransitionTo($target)) {
            throw new CulturalEventDomainException(sprintf(
                'Prelaz Održavanja %s → %s nije dozvoljen.',
                $occurrence->statusLabel(),
                CulturalOccurrence::STATUS_LABELS[$target] ?? $target
            ));
        }
    }

    private function emitOccurrenceUser(
        CulturalOccurrence $occurrence,
        User $actor,
        string $catalogId,
        ?CarbonInterface $persistAt = null,
    ): void {
        $eventId = $catalogId === CulturalActivityCatalog::EV_12
            ? CulturalActivityEventId::once($catalogId, (int) $occurrence->id)
            : CulturalActivityEventId::repeatable(
                $catalogId,
                (int) $occurrence->id,
                $this->occurrenceTerminIdentity($occurrence),
                $persistAt ?? $occurrence->updated_at ?? now()
            );

        $this->activityEmitter->emitUser(
            $catalogId,
            $eventId,
            $actor,
            (int) $occurrence->id,
            $persistAt ?? $occurrence->updated_at ?? now(),
            [
                'occurrence_id' => (int) $occurrence->id,
                'entry_id' => (int) $occurrence->event_entry_id,
            ],
            $occurrence->eventEntry?->organizer_id !== null ? (int) $occurrence->eventEntry->organizer_id : null,
        );
    }

    private function emitOccurrenceSystem(CulturalOccurrence $occurrence): void
    {
        $this->activityEmitter->emitSystem(
            CulturalActivityCatalog::EV_19,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_19, (int) $occurrence->id),
            (int) $occurrence->id,
            $occurrence->updated_at ?? now(),
            [
                'occurrence_id' => (int) $occurrence->id,
                'entry_id' => (int) $occurrence->event_entry_id,
            ],
        );
    }

    /**
     * @return array<string, scalar|null>
     */
    private function occurrenceTerminIdentity(CulturalOccurrence $occurrence): array
    {
        $datum = $occurrence->datum;
        $datumString = $datum instanceof \DateTimeInterface
            ? $datum->format('Y-m-d')
            : (string) $datum;

        return [
            'datum' => $datumString,
            'vrijeme_od' => $occurrence->vrijeme_od,
            'vrijeme_do' => $occurrence->vrijeme_do,
            'cjelodnevno' => (bool) $occurrence->cjelodnevno ? 1 : 0,
            'location_id' => $occurrence->location_id !== null ? (int) $occurrence->location_id : null,
        ];
    }
}
