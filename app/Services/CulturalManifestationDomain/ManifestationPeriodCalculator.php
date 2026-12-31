<?php

namespace App\Services\CulturalManifestationDomain;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class ManifestationPeriodCalculator
{
    /**
     * @return array{start: CarbonInterface, end: CarbonInterface}|null
     */
    public function calculate(CulturalManifestation $manifestation): ?array
    {
        if ($this->hasCompleteManualPeriod($manifestation)) {
            return $this->manualWindow($manifestation);
        }

        return $this->periodFromOccurrences($this->relevantOccurrences($manifestation));
    }

    public function hasCompleteManualPeriod(CulturalManifestation $manifestation): bool
    {
        return $this->dateOnly($manifestation->period_start) !== null
            && $this->dateOnly($manifestation->period_end) !== null;
    }

    /**
     * @param  Collection<int, CulturalOccurrence>  $derivedOccurrences
     * @return array{start: CarbonInterface, end: CarbonInterface}|null
     */
    public function calculateFromPrefetch(CulturalManifestation $manifestation, Collection $derivedOccurrences): ?array
    {
        if ($this->hasCompleteManualPeriod($manifestation)) {
            return $this->manualWindow($manifestation);
        }

        return $this->periodFromOccurrences($derivedOccurrences);
    }

    /**
     * Read-side helper: period from already-loaded relevant OCC (no DB query).
     * Kraj je najkasniji stvarni završetak, ne završetak termina koji posljednji počinje.
     *
     * @param  Collection<int, CulturalOccurrence>  $occurrences
     * @return array{start: CarbonInterface, end: CarbonInterface}|null
     */
    public function periodFromOccurrences(Collection $occurrences): ?array
    {
        if ($occurrences->isEmpty()) {
            return null;
        }

        $start = null;
        $end = null;

        foreach ($occurrences as $occurrence) {
            if (! $occurrence instanceof CulturalOccurrence) {
                continue;
            }

            $occurrenceStart = $this->startAt($occurrence);
            $occurrenceEnd = $occurrence->expiresAt();

            if ($start === null || $occurrenceStart->lt($start)) {
                $start = $occurrenceStart;
            }
            if ($end === null || $occurrenceEnd->gt($end)) {
                $end = $occurrenceEnd;
            }
        }

        if ($start === null || $end === null) {
            return null;
        }

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    public function hasExpired(CulturalManifestation $manifestation, ?CarbonInterface $now = null): bool
    {
        return $this->hasExpiredPeriod($this->calculate($manifestation), $now);
    }

    /**
     * @param  array{start: CarbonInterface, end: CarbonInterface}|null  $period
     */
    public function hasExpiredPeriod(?array $period, ?CarbonInterface $now = null): bool
    {
        if ($period === null) {
            return false;
        }

        $now ??= now((string) config('app.timezone'));

        return Carbon::parse($now)->greaterThan($period['end']);
    }

    /**
     * Javni skup: objavljeni, otkazani i arhivirani sa sačuvanim javnim porijeklom.
     */
    public function isPublicProgramEvent(CulturalEventEntry $entry): bool
    {
        if (in_array($entry->status, CulturalEventEntry::PUBLICLY_VISIBLE_STATUSES, true)) {
            return true;
        }

        return $entry->status === CulturalEventEntry::STATUS_ARCHIVED
            && in_array($entry->archived_from_status, CulturalEventEntry::ARCHIVED_FROM_STATUSES, true);
    }

    public function occurrenceCountsTowardPeriod(CulturalEventEntry $entry, CulturalOccurrence $occurrence): bool
    {
        if (! $this->isPublicProgramEvent($entry)) {
            return false;
        }

        if (! in_array($occurrence->status, [
            CulturalOccurrence::STATUS_PLANNED,
            CulturalOccurrence::STATUS_FINISHED,
        ], true)) {
            return false;
        }

        $cancelledOrigin = $entry->status === CulturalEventEntry::STATUS_CANCELLED
            || $entry->archived_from_status === CulturalEventEntry::STATUS_CANCELLED;

        if ($cancelledOrigin && $occurrence->status !== CulturalOccurrence::STATUS_FINISHED) {
            return false;
        }

        return true;
    }

    /**
     * Batch load relevant OCC for many MF IDs (same filters as relevantOccurrences).
     *
     * @param  list<int|string>  $manifestationIds
     * @return Collection<int, Collection<int, CulturalOccurrence>>
     */
    public function relevantOccurrencesGroupedByManifestation(array $manifestationIds): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $manifestationIds)));
        if ($ids === []) {
            return collect();
        }

        $entryTable = (new CulturalEventEntry)->getTable();
        $occTable = (new CulturalOccurrence)->getTable();

        $rows = CulturalOccurrence::query()
            ->from($occTable)
            ->join($entryTable, "{$entryTable}.id", '=', "{$occTable}.event_entry_id")
            ->whereIn("{$entryTable}.manifestation_id", $ids)
            ->where(function ($query) use ($entryTable): void {
                $query->whereIn("{$entryTable}.status", CulturalEventEntry::PUBLICLY_VISIBLE_STATUSES)
                    ->orWhere(function ($archived) use ($entryTable): void {
                        $archived->where("{$entryTable}.status", CulturalEventEntry::STATUS_ARCHIVED)
                            ->whereIn("{$entryTable}.archived_from_status", CulturalEventEntry::ARCHIVED_FROM_STATUSES);
                    });
            })
            ->whereIn("{$occTable}.status", [
                CulturalOccurrence::STATUS_PLANNED,
                CulturalOccurrence::STATUS_FINISHED,
            ])
            ->where(function ($query) use ($entryTable, $occTable): void {
                $query->where(function ($open) use ($entryTable): void {
                    $open->where("{$entryTable}.status", '!=', CulturalEventEntry::STATUS_CANCELLED)
                        ->where(function ($origin) use ($entryTable): void {
                            $origin->whereNull("{$entryTable}.archived_from_status")
                                ->orWhere("{$entryTable}.archived_from_status", '!=', CulturalEventEntry::STATUS_CANCELLED);
                        });
                })->orWhere("{$occTable}.status", CulturalOccurrence::STATUS_FINISHED);
            })
            ->orderBy("{$occTable}.datum")
            ->orderByRaw("COALESCE(NULLIF(TRIM({$occTable}.vrijeme_od), ''), '00:00:00')")
            ->orderBy("{$occTable}.id")
            ->select([
                "{$occTable}.*",
                "{$entryTable}.manifestation_id as period_manifestation_id",
            ])
            ->get();

        return $rows
            ->groupBy(fn (CulturalOccurrence $occurrence): int => (int) $occurrence->getAttribute('period_manifestation_id'))
            ->map(fn (Collection $group): Collection => $group->values());
    }

    /**
     * Datumi otkazanih i odgođenih termina javnog skupa. Ne ulaze u prikazani period.
     *
     * @return array{start: CarbonInterface, end: CarbonInterface}|null
     */
    public function cancelledProgramWindow(CulturalManifestation $manifestation): ?array
    {
        if ($this->hasCompleteManualPeriod($manifestation)) {
            return null;
        }

        if ($this->calculate($manifestation) !== null) {
            return null;
        }

        $dates = $this->publicOccurrenceDates($manifestation, [
            CulturalOccurrence::STATUS_CANCELLED,
            CulturalOccurrence::STATUS_POSTPONED,
        ]);

        if ($dates === []) {
            return null;
        }

        $timezone = (string) config('app.timezone');

        return [
            'start' => Carbon::parse($dates[0], $timezone)->startOfDay(),
            'end' => Carbon::parse($dates[array_key_last($dates)], $timezone)->endOfDay(),
        ];
    }

    public function hasAnyPublicOccurrenceDate(CulturalManifestation $manifestation): bool
    {
        return $this->publicOccurrenceDates($manifestation, null) !== [];
    }

    /**
     * @param  list<string>|null  $statuses
     * @return list<string>
     */
    private function publicOccurrenceDates(CulturalManifestation $manifestation, ?array $statuses): array
    {
        $entryTable = (new CulturalEventEntry)->getTable();
        $occTable = (new CulturalOccurrence)->getTable();

        $query = CulturalOccurrence::query()
            ->from($occTable)
            ->join($entryTable, "{$entryTable}.id", '=', "{$occTable}.event_entry_id")
            ->where("{$entryTable}.manifestation_id", $manifestation->id)
            ->where(function ($status) use ($entryTable): void {
                $status->whereIn("{$entryTable}.status", CulturalEventEntry::PUBLICLY_VISIBLE_STATUSES)
                    ->orWhere(function ($archived) use ($entryTable): void {
                        $archived->where("{$entryTable}.status", CulturalEventEntry::STATUS_ARCHIVED)
                            ->whereIn("{$entryTable}.archived_from_status", CulturalEventEntry::ARCHIVED_FROM_STATUSES);
                    });
            });

        if ($statuses !== null) {
            $query->whereIn("{$occTable}.status", $statuses);
        }

        return $query
            ->orderBy("{$occTable}.datum")
            ->pluck("{$occTable}.datum")
            ->map(fn (mixed $datum): string => $this->dateOnly($datum) ?? '')
            ->filter(fn (string $datum): bool => $datum !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, CulturalOccurrence>
     */
    private function relevantOccurrences(CulturalManifestation $manifestation): Collection
    {
        return $this->relevantOccurrencesGroupedByManifestation([(int) $manifestation->id])
            ->get((int) $manifestation->id, collect());
    }

    /**
     * @return array{start: CarbonInterface, end: CarbonInterface}
     */
    private function manualWindow(CulturalManifestation $manifestation): array
    {
        $timezone = (string) config('app.timezone');
        $start = Carbon::parse((string) $this->dateOnly($manifestation->period_start), $timezone)->startOfDay();
        $end = Carbon::parse((string) $this->dateOnly($manifestation->period_end), $timezone)->endOfDay();

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    private function dateOnly(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        $text = trim((string) $value);

        return $text === '' ? null : Carbon::parse($text)->toDateString();
    }

    private function startAt(CulturalOccurrence $occurrence): CarbonInterface
    {
        $start = $occurrence->startsAt();
        if ($start !== null) {
            return $start;
        }

        $date = $occurrence->datum instanceof CarbonInterface
            ? $occurrence->datum->format('Y-m-d')
            : Carbon::parse((string) $occurrence->datum)->format('Y-m-d');

        return Carbon::parse($date, (string) config('app.timezone'))->startOfDay();
    }
}
