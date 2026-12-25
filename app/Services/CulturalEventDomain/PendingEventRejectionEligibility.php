<?php

namespace App\Services\CulturalEventDomain;

use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * CR-012 — jedinstveni predikat podobnosti za odbijanje događaja na odobrenju.
 * Istek se računa po PO-AUTO-02 (expiresAt / isExpiredAt), bez čekanja na cron.
 */
final class PendingEventRejectionEligibility
{
    public const DEFAULT_EXPIRED_REASON = 'Vrijeme održavanja događaja je isteklo.';

    public const DEFAULT_ALL_CANCELLED_REASON = 'Sva održavanja događaja su otkazana.';

    public function isEligibleForRejection(CulturalEventEntry $entry, ?CarbonInterface $now = null): bool
    {
        if (! $entry->isPendingApproval()) {
            return false;
        }

        $occurrences = $this->occurrencesOf($entry);
        if ($occurrences->isEmpty()) {
            return false;
        }

        $now ??= now((string) config('app.timezone'));

        foreach ($occurrences as $occurrence) {
            if ($occurrence->status === CulturalOccurrence::STATUS_POSTPONED) {
                return false;
            }

            if ($occurrence->status === CulturalOccurrence::STATUS_PLANNED && ! $occurrence->isExpiredAt($now)) {
                return false;
            }
        }

        return true;
    }

    public function canApprove(CulturalEventEntry $entry, ?CarbonInterface $now = null): bool
    {
        return $entry->isPendingApproval()
            && $this->occurrencesOf($entry)->isNotEmpty()
            && ! $this->isEligibleForRejection($entry, $now);
    }

    public function canReturnToDraft(CulturalEventEntry $entry, ?CarbonInterface $now = null): bool
    {
        return $entry->isPendingApproval()
            && ! $this->isEligibleForRejection($entry, $now);
    }

    public function blocksFeaturingDecisions(CulturalEventEntry $entry, ?CarbonInterface $now = null): bool
    {
        return $entry->isRejected() || $this->isEligibleForRejection($entry, $now);
    }

    public function allOccurrencesCancelled(CulturalEventEntry $entry): bool
    {
        $occurrences = $this->occurrencesOf($entry);
        if ($occurrences->isEmpty()) {
            return false;
        }

        return $occurrences->every(
            fn (CulturalOccurrence $occurrence): bool => $occurrence->status === CulturalOccurrence::STATUS_CANCELLED
        );
    }

    public function listBadge(CulturalEventEntry $entry, ?CarbonInterface $now = null): ?string
    {
        if (! $this->isEligibleForRejection($entry, $now)) {
            return null;
        }

        return $this->allOccurrencesCancelled($entry) ? 'Otkazani termini' : 'Istekli termini';
    }

    public function warningText(CulturalEventEntry $entry, ?CarbonInterface $now = null): ?string
    {
        if (! $this->isEligibleForRejection($entry, $now)) {
            return null;
        }

        if ($this->allOccurrencesCancelled($entry)) {
            return 'Sva održavanja su otkazana. Objava više nije moguća.';
        }

        return 'Održavanja su istekla. Objava više nije moguća.';
    }

    public function defaultRejectionReason(CulturalEventEntry $entry, ?CarbonInterface $now = null): string
    {
        if ($this->allOccurrencesCancelled($entry) && $this->isEligibleForRejection($entry, $now)) {
            return self::DEFAULT_ALL_CANCELLED_REASON;
        }

        return self::DEFAULT_EXPIRED_REASON;
    }

    /**
     * Isključi događaje na odobrenju koji su podobni za odbijanje.
     *
     * @param  Builder<CulturalEventEntry>  $query
     * @return Builder<CulturalEventEntry>
     */
    public function excludePendingEventsEligibleForRejection(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $now ??= now((string) config('app.timezone'));

        return $query->where(function (Builder $decidable) use ($now): void {
            $decidable
                ->where('status', '!=', CulturalEventEntry::STATUS_PENDING_APPROVAL)
                ->orWhere(function (Builder $pending) use ($now): void {
                    $pending->where('status', CulturalEventEntry::STATUS_PENDING_APPROVAL)
                        ->where(function (Builder $open) use ($now): void {
                            $open->whereDoesntHave('occurrences')
                                ->orWhereHas('occurrences', function (Builder $occurrence): void {
                                    $occurrence->where('status', CulturalOccurrence::STATUS_POSTPONED);
                                })
                                ->orWhereHas('occurrences', function (Builder $occurrence) use ($now): void {
                                    $this->constrainUnexpiredPlanned($occurrence, $now);
                                });
                        });
                });
        });
    }

    /**
     * @param  Builder<CulturalOccurrence>  $query
     * @return Builder<CulturalOccurrence>
     */
    public function constrainUnexpiredPlanned(Builder $query, CarbonInterface $now): Builder
    {
        $tz = (string) config('app.timezone');
        $localNow = $now->copy()->timezone($tz);
        $today = $localNow->toDateString();
        $nowTime = $localNow->format('H:i:s');

        return $query
            ->where('status', CulturalOccurrence::STATUS_PLANNED)
            ->where(function (Builder $unexpired) use ($today, $nowTime): void {
                $unexpired->whereDate('datum', '>', $today)
                    ->orWhere(function (Builder $sameDay) use ($today, $nowTime): void {
                        $sameDay->whereDate('datum', '=', $today)
                            ->where(function (Builder $time) use ($nowTime): void {
                                $time->whereNull('vrijeme_do')
                                    ->orWhereRaw("TRIM(vrijeme_do) = ''")
                                    ->orWhereTime('vrijeme_do', '>=', $nowTime);
                            });
                    });
            });
    }

    /**
     * @return Collection<int, CulturalOccurrence>
     */
    private function occurrencesOf(CulturalEventEntry $entry): Collection
    {
        if ($entry->relationLoaded('occurrences')) {
            return $entry->occurrences;
        }

        return $entry->occurrences()->get();
    }
}
