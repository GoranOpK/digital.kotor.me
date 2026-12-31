<?php

namespace App\Services\CulturalCalendar;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use App\Services\CulturalManifestationDomain\ManifestationArchiveDecision;
use App\Services\CulturalManifestationDomain\ManifestationPeriodCalculator;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Javni read SSOT za Manifestacije (PHASE 6B-03 / PO-6B-08 / PO-6B-09).
 *
 * Odvojeno od CulturalPublicEventQuery — Event+MF combined search je CulturalPublicSearchQuery (6B-04).
 */
final class CulturalPublicManifestationQuery
{
    public function __construct(
        private readonly ManifestationPeriodCalculator $periodCalculator = new ManifestationPeriodCalculator,
        private readonly ?ManifestationArchiveDecision $archiveDecision = null,
    ) {}

    /**
     * Aktivna javna lista: Objavljene + Otkazane dok period nije istekao.
     * Arhivirane / draft / pending / returned — van liste.
     */
    public function base(?CarbonInterface $now = null): Builder
    {
        $expiredCancelledIds = $this->expiredCancelledManifestationIds($now);

        return CulturalManifestation::query()
            ->where(function (Builder $query) use ($expiredCancelledIds): void {
                $query->where('status', CulturalManifestation::STATUS_PUBLISHED)
                    ->orWhere(function (Builder $cancelled) use ($expiredCancelledIds): void {
                        $cancelled->where('status', CulturalManifestation::STATUS_CANCELLED);
                        if ($expiredCancelledIds !== []) {
                            $cancelled->whereNotIn('id', $expiredCancelledIds);
                        }
                    });
            });
    }

    /**
     * Canonical detail: published | cancelled | archived.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findPublicForShow(int|string $id): CulturalManifestation
    {
        return CulturalManifestation::query()
            ->whereKey($id)
            ->whereIn('status', [
                CulturalManifestation::STATUS_PUBLISHED,
                CulturalManifestation::STATUS_CANCELLED,
                CulturalManifestation::STATUS_ARCHIVED,
            ])
            ->with($this->publicShowEagerLoad())
            ->firstOrFail();
    }

    /**
     * Naslovna sekcija: najviše tri objavljene manifestacije koje su u toku ili predstoje.
     * Period i istek dolaze iz ManifestationPeriodCalculator (CR-005). Istekle, bez perioda
     * i sve koje nijesu objavljene ne ulaze. Redoslijed: u toku, zatim najbliži početak.
     *
     * @return Collection<int, CulturalManifestation>
     */
    public function homepageCurrentAndUpcoming(int $limit = 3, ?CarbonInterface $now = null): Collection
    {
        $now ??= now((string) config('app.timezone'));
        $manifestations = $this->withDerivedPeriodSelect(
            CulturalManifestation::query()->where('status', CulturalManifestation::STATUS_PUBLISHED)
        )->with(['coverMedia', 'organizer'])->get();

        $derivedIds = $manifestations
            ->filter(fn (CulturalManifestation $manifestation): bool => ! $this->periodCalculator->hasCompleteManualPeriod($manifestation))
            ->map(fn (CulturalManifestation $manifestation): int => (int) $manifestation->id)
            ->all();
        $grouped = $this->periodCalculator->relevantOccurrencesGroupedByManifestation($derivedIds);

        $rows = [];
        foreach ($manifestations as $manifestation) {
            $period = $this->periodCalculator->calculateFromPrefetch(
                $manifestation,
                $grouped->get((int) $manifestation->id, collect())
            );
            if ($period === null || $this->periodCalculator->hasExpiredPeriod($period, $now)) {
                continue;
            }

            $start = Carbon::parse($period['start']);
            $end = Carbon::parse($period['end']);
            $moment = Carbon::parse($now);
            $inProgress = $moment->greaterThanOrEqualTo($start) && $moment->lessThanOrEqualTo($end);
            $upcoming = $start->greaterThan($moment);
            if (! $inProgress && ! $upcoming) {
                continue;
            }

            $manifestation->setAttribute('homepage_period_label', $this->formatPeriodLabel($period));
            $manifestation->setAttribute('homepage_period_start', $start->toDateTimeString());
            $manifestation->setAttribute('homepage_in_progress', $inProgress);
            $rows[] = $manifestation;
        }

        return collect($rows)
            ->sort(function (CulturalManifestation $left, CulturalManifestation $right): int {
                $phase = ((int) $right->getAttribute('homepage_in_progress')) <=> ((int) $left->getAttribute('homepage_in_progress'));
                if ($phase !== 0) {
                    return $phase;
                }

                $start = strcmp(
                    (string) $left->getAttribute('homepage_period_start'),
                    (string) $right->getAttribute('homepage_period_start')
                );
                if ($start !== 0) {
                    return $start;
                }

                $name = strcmp(mb_strtolower((string) $left->naziv), mb_strtolower((string) $right->naziv));
                if ($name !== 0) {
                    return $name;
                }

                return $left->id <=> $right->id;
            })
            ->take($limit)
            ->values();
    }

    /**
     * Aktivna lista sort: (1) datum početka, (2) naziv, (3) id.
     *
     * derived_period_start / derived_period_end: read-only MIN/MAX(datum) sa
     * istim OCC filterima kao ManifestationPeriodCalculator (za ordering + card label).
     */
    public function orderedForActiveList(?Builder $query = null): Builder
    {
        $query ??= $this->base();
        $mfTable = (new CulturalManifestation)->getTable();

        return $this->withDerivedPeriodSelect($query)
            ->withCount([
                'events as published_events_count' => function (Builder $events): void {
                    $this->constrainPublicProgramEvents($events);
                },
            ])
            ->with(['coverMedia', 'organizer'])
            ->orderByRaw('CASE WHEN derived_period_start IS NULL THEN 1 ELSE 0 END')
            ->orderBy('derived_period_start')
            ->orderBy("{$mfTable}.naziv")
            ->orderBy("{$mfTable}.id");
    }

    /**
     * PO-6B-05: tekstualna pretraga MF — samo naziv + opis (partial, case-insensitive).
     * Prazan / whitespace → ignore. NULL opis ne eliminiše red.
     *
     * @param  Builder<CulturalManifestation>|null  $query
     * @return Builder<CulturalManifestation>
     */
    public function filterByQ(?string $term, ?Builder $query = null): Builder
    {
        $query ??= $this->base();

        $term = is_string($term) ? trim($term) : '';
        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $mfTable = (new CulturalManifestation)->getTable();

        return $query->where(function (Builder $outer) use ($like, $mfTable): void {
            $outer->where("{$mfTable}.naziv", 'like', $like)
                ->orWhere("{$mfTable}.opis", 'like', $like);
        });
    }

    /**
     * Lightweight projection for combined search (PO-6B-10).
     *
     * @param  Builder<CulturalManifestation>|null  $query
     * @return Collection<int, object{id: int, title: string, temporal_key: ?string}>
     */
    public function combinedSortProjections(?Builder $query = null): Collection
    {
        $mfTable = (new CulturalManifestation)->getTable();
        $query ??= $this->base();
        [$periodStartSql, $periodStartBindings] = $this->effectivePeriodSelectSql('MIN');

        return $query
            ->select([
                "{$mfTable}.id",
                "{$mfTable}.naziv",
            ])
            ->selectRaw("{$periodStartSql} as derived_period_start", $periodStartBindings)
            ->get()
            ->map(function (CulturalManifestation $manifestation): object {
                $start = $manifestation->getAttribute('derived_period_start');

                return (object) [
                    'id' => (int) $manifestation->id,
                    'title' => (string) $manifestation->naziv,
                    'temporal_key' => $this->normalizeTemporalDateKey($start),
                ];
            });
    }

    /**
     * @param  Builder<CulturalManifestation>  $query
     * @return Builder<CulturalManifestation>
     */
    public function withDerivedPeriodSelect(Builder $query): Builder
    {
        $mfTable = (new CulturalManifestation)->getTable();

        [$periodStartSql, $periodStartBindings] = $this->effectivePeriodSelectSql('MIN');
        [$periodEndSql, $periodEndBindings] = $this->effectivePeriodSelectSql('MAX');

        return $query
            ->select("{$mfTable}.*")
            ->selectRaw("{$periodStartSql} as derived_period_start", $periodStartBindings)
            ->selectRaw("{$periodEndSql} as derived_period_end", $periodEndBindings);
    }

    private function archiveDecision(): ManifestationArchiveDecision
    {
        return $this->archiveDecision ?? new ManifestationArchiveDecision($this->periodCalculator);
    }

    private function normalizeTemporalDateKey(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)
                ->timezone((string) config('app.timezone'))
                ->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * PO-6B-09: MF se smije prikazati na Event detailu.
     */
    public function isPubliclyLinkable(?CulturalManifestation $manifestation): bool
    {
        if ($manifestation === null) {
            return false;
        }

        return in_array($manifestation->status, [
            CulturalManifestation::STATUS_PUBLISHED,
            CulturalManifestation::STATUS_CANCELLED,
            CulturalManifestation::STATUS_ARCHIVED,
        ], true);
    }

    /**
     * Izvedeni period za javni prikaz (reuse calculator).
     *
     * @return array{start: CarbonInterface, end: CarbonInterface}|null
     */
    public function period(CulturalManifestation $manifestation): ?array
    {
        return $this->periodCalculator->calculate($manifestation);
    }

    public function formatPeriodLabel(?array $period): ?string
    {
        if ($period === null) {
            return null;
        }

        $start = Carbon::parse($period['start'])->format('d.m.Y');
        $end = Carbon::parse($period['end'])->format('d.m.Y');

        return $start === $end ? $start : "{$start} – {$end}";
    }

    /**
     * Card label from list-query derived date aggregates (no per-row period query).
     */
    public function formatDerivedPeriodLabel(mixed $startDate, mixed $endDate): ?string
    {
        if ($startDate === null || $endDate === null || $startDate === '' || $endDate === '') {
            return null;
        }

        $start = Carbon::parse((string) $startDate)->format('d.m.Y');
        $end = Carbon::parse((string) $endDate)->format('d.m.Y');

        return $start === $end ? $start : "{$start} – {$end}";
    }

    /**
     * Program: javno vidljivi Eventi × Održavanja, sort datum → vrijeme → naziv → occ.id.
     *
     * @return Collection<string, Collection<int, array{
     *     occurrence: CulturalOccurrence,
     *     event: CulturalEventEntry,
     *     date_key: string,
     *     time_key: string,
     *     event_name: string
     * }>>
     */
    public function programGroupedByDate(CulturalManifestation $manifestation): Collection
    {
        $rows = collect();

        $eventQuery = app(CulturalPublicEventQuery::class);

        foreach ($manifestation->events as $event) {
            if (! $this->periodCalculator->isPublicProgramEvent($event)) {
                continue;
            }

            $linkable = $eventQuery->isPubliclyShowable($event);

            foreach ($event->occurrences as $occurrence) {
                $dateKey = $occurrence->datum instanceof CarbonInterface
                    ? $occurrence->datum->format('Y-m-d')
                    : Carbon::parse((string) $occurrence->datum)->format('Y-m-d');

                $timeRaw = trim((string) ($occurrence->vrijeme_od ?? ''));
                $timeKey = $timeRaw !== '' ? $timeRaw : '99:99:99';

                $rows->push([
                    'occurrence' => $occurrence,
                    'event' => $event,
                    'date_key' => $dateKey,
                    'time_key' => $timeKey,
                    'event_name' => (string) $event->naslov,
                    'event_linkable' => $linkable,
                ]);
            }
        }

        $sorted = $rows->sort(function (array $a, array $b): int {
            $dateCmp = strcmp($a['date_key'], $b['date_key']);
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            $timeCmp = strcmp($a['time_key'], $b['time_key']);
            if ($timeCmp !== 0) {
                return $timeCmp;
            }

            $nameCmp = strcmp(mb_strtolower($a['event_name']), mb_strtolower($b['event_name']));
            if ($nameCmp !== 0) {
                return $nameCmp;
            }

            return $a['occurrence']->id <=> $b['occurrence']->id;
        })->values();

        return $sorted->groupBy('date_key');
    }

    /**
     * Cancelled expiry via one batched OCC load + calculator SSOT (no per-MF period query).
     *
     * @return list<int>
     */
    private function expiredCancelledManifestationIds(?CarbonInterface $now = null): array
    {
        $cancelled = CulturalManifestation::query()
            ->where('status', CulturalManifestation::STATUS_CANCELLED)
            ->get(['id', 'status', 'period_start', 'period_end']);

        if ($cancelled->isEmpty()) {
            return [];
        }

        $derivedIds = $cancelled
            ->filter(fn (CulturalManifestation $manifestation): bool => ! $this->periodCalculator->hasCompleteManualPeriod($manifestation))
            ->map(fn (CulturalManifestation $manifestation): int => (int) $manifestation->id)
            ->all();
        $grouped = $this->periodCalculator->relevantOccurrencesGroupedByManifestation($derivedIds);

        $expired = [];
        foreach ($cancelled as $manifestation) {
            $period = $this->periodCalculator->calculateFromPrefetch(
                $manifestation,
                $grouped->get((int) $manifestation->id, collect())
            );

            if ($this->periodCalculator->hasExpiredPeriod($period, $now)) {
                $expired[] = (int) $manifestation->id;

                continue;
            }

            $reason = $this->archiveDecision()->decide($manifestation, $now)['reason'];
            if (in_array($reason, ['fallback_expired', 'manual_expired'], true)) {
                $expired[] = (int) $manifestation->id;
            }
        }

        return $expired;
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function derivedPeriodAggregateSql(string $aggregate): array
    {
        $mfTable = (new CulturalManifestation)->getTable();
        $entryTable = (new CulturalEventEntry)->getTable();
        $occTable = (new CulturalOccurrence)->getTable();
        $fn = strtoupper($aggregate) === 'MAX' ? 'MAX' : 'MIN';

        $sql = "(
            SELECT {$fn}({$occTable}.datum)
            FROM {$occTable}
            INNER JOIN {$entryTable} ON {$entryTable}.id = {$occTable}.event_entry_id
            WHERE {$entryTable}.manifestation_id = {$mfTable}.id
              AND (
                    {$entryTable}.status IN (?, ?)
                    OR (
                        {$entryTable}.status = ?
                        AND {$entryTable}.archived_from_status IN (?, ?)
                    )
              )
              AND {$occTable}.status IN (?, ?)
              AND (
                    (
                        {$entryTable}.status <> ?
                        AND (
                            {$entryTable}.archived_from_status IS NULL
                            OR {$entryTable}.archived_from_status <> ?
                        )
                    )
                    OR {$occTable}.status = ?
              )
        )";

        return [
            $sql,
            [
                CulturalEventEntry::STATUS_PUBLISHED,
                CulturalEventEntry::STATUS_CANCELLED,
                CulturalEventEntry::STATUS_ARCHIVED,
                CulturalEventEntry::STATUS_PUBLISHED,
                CulturalEventEntry::STATUS_CANCELLED,
                CulturalOccurrence::STATUS_PLANNED,
                CulturalOccurrence::STATUS_FINISHED,
                CulturalEventEntry::STATUS_CANCELLED,
                CulturalEventEntry::STATUS_CANCELLED,
                CulturalOccurrence::STATUS_FINISHED,
            ],
        ];
    }

    /**
     * @param  Builder<\App\Models\CulturalEventEntry>|\Illuminate\Database\Eloquent\Relations\Relation  $events
     */
    public function constrainPublicProgramEvents($events): void
    {
        $events->where(function ($query): void {
            $query->whereIn('status', CulturalEventEntry::PUBLICLY_VISIBLE_STATUSES)
                ->orWhere(function ($archived): void {
                    $archived->where('status', CulturalEventEntry::STATUS_ARCHIVED)
                        ->whereIn('archived_from_status', CulturalEventEntry::ARCHIVED_FROM_STATUSES);
                });
        });
    }

    public function programIsFullyCancelled(CulturalManifestation $manifestation): bool
    {
        if ($this->periodCalculator->hasCompleteManualPeriod($manifestation)) {
            return false;
        }

        return $this->periodCalculator->calculate($manifestation) === null
            && $this->periodCalculator->cancelledProgramWindow($manifestation) !== null;
    }

    public function cancelledProgramLabel(CulturalManifestation $manifestation): ?string
    {
        return $this->formatPeriodLabel($this->periodCalculator->cancelledProgramWindow($manifestation));
    }

    /**
     * Ručni par, kada su oba datuma upisana, ima prednost nad izvedenim MIN/MAX.
     * Nepotpun par ne pravi hibridni period.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function effectivePeriodSelectSql(string $aggregate): array
    {
        [$subquery, $bindings] = $this->derivedPeriodAggregateSql($aggregate);
        $mfTable = (new CulturalManifestation)->getTable();
        $column = strtoupper($aggregate) === 'MAX' ? 'period_end' : 'period_start';

        return [
            "CASE WHEN {$mfTable}.period_start IS NOT NULL AND {$mfTable}.period_end IS NOT NULL THEN {$mfTable}.{$column} ELSE {$subquery} END",
            $bindings,
        ];
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    private function publicShowEagerLoad(): array
    {
        return [
            'organizer',
            'coverMedia',
            'events' => function ($query): void {
                $this->constrainPublicProgramEvents($query);
                $query->orderBy('naslov')
                    ->orderBy('id');
            },
            'events.occurrences' => function ($query): void {
                $query->orderBy('datum')
                    ->orderByRaw("COALESCE(NULLIF(TRIM(vrijeme_od), ''), '99:99:99')")
                    ->orderBy('id');
            },
            'events.occurrences.location',
        ];
    }
}
