<?php

namespace App\Services\CulturalCalendar;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * KK-BUG-003 — javni pregled jednog datuma za moderatorski dijalog.
 * Ne proširuje prava izmjene. Efektivni period manifestacije je javni CR-005 period.
 */
final class ModeratorCalendarDayPreview
{
    public function __construct(
        private readonly CulturalPublicEventQuery $events,
        private readonly CulturalPublicManifestationQuery $manifestations,
    ) {}

    /**
     * @return array<string, array{events: list<array{naslov: string, vrijeme: string, lokacija: string, url: string}>, manifestations: list<array{naziv: string, period: string, url: string}>}>
     */
    public function forRange(CarbonInterface $rangeStart, CarbonInterface $rangeEnd): array
    {
        $start = $rangeStart->copy()->startOfDay()->toDateString();
        $end = $rangeEnd->copy()->startOfDay()->toDateString();
        $cards = [];

        $published = CulturalEventEntry::query()->where('status', CulturalEventEntry::STATUS_PUBLISHED);
        $entries = $this->events
            ->filterByMonth($rangeStart->format('Y-m'), $published)
            ->with(['occurrences.location'])
            ->get();

        foreach ($entries as $entry) {
            $byDate = [];
            foreach ($entry->occurrences as $occurrence) {
                if (! $this->isActiveOnPublishedEvent($occurrence)) {
                    continue;
                }

                $date = $occurrence->datum instanceof CarbonInterface
                    ? $occurrence->datum->format('Y-m-d')
                    : Carbon::parse((string) $occurrence->datum)->format('Y-m-d');

                if ($date < $start || $date > $end) {
                    continue;
                }

                $time = $occurrence->cjelodnevno
                    ? 'Cjelodnevno'
                    : $this->clock($occurrence->vrijeme_od);
                $existing = $byDate[$date] ?? null;
                if ($existing !== null && strcmp($existing['sort'], $time) <= 0) {
                    continue;
                }

                $byDate[$date] = [
                    'sort' => $time,
                    'naslov' => (string) $entry->naslov,
                    'vrijeme' => $time !== '' ? $time : '—',
                    'lokacija' => $occurrence->publicLocationDisplayName() ?: '—',
                    'url' => route('cultural-calendar.show', $entry),
                    'id' => (int) $entry->id,
                ];
            }

            foreach ($byDate as $date => $row) {
                $cards[$date]['events'][] = $row;
            }
        }

        $manifestations = $this->manifestations->withDerivedPeriodSelect(
            CulturalManifestation::query()->where('status', CulturalManifestation::STATUS_PUBLISHED)
        )->orderBy('naziv')->orderBy('id')->get();

        foreach ($manifestations as $manifestation) {
            $periodStart = $this->dateKey($manifestation->getAttribute('derived_period_start'));
            $periodEnd = $this->dateKey($manifestation->getAttribute('derived_period_end'));
            if ($periodStart === null || $periodEnd === null || $periodEnd < $periodStart) {
                continue;
            }

            $row = [
                'naziv' => (string) $manifestation->naziv,
                'period' => Carbon::parse($periodStart)->format('d.m.Y').' – '.Carbon::parse($periodEnd)->format('d.m.Y'),
                'url' => route('cultural-calendar.manifestation', $manifestation),
                'id' => (int) $manifestation->id,
            ];

            $cursor = Carbon::parse(max($start, $periodStart))->startOfDay();
            $last = Carbon::parse(min($end, $periodEnd))->startOfDay();
            for ($day = $cursor->copy(); $day->lte($last); $day->addDay()) {
                $cards[$day->toDateString()]['manifestations'][] = $row;
            }
        }

        foreach ($cards as $date => $card) {
            $events = $card['events'] ?? [];
            usort($events, function (array $a, array $b): int {
                return [$a['sort'], mb_strtolower($a['naslov']), $a['id']]
                    <=> [$b['sort'], mb_strtolower($b['naslov']), $b['id']];
            });
            $manifestationRows = $card['manifestations'] ?? [];
            usort($manifestationRows, function (array $a, array $b): int {
                return [mb_strtolower($a['naziv']), $a['id']] <=> [mb_strtolower($b['naziv']), $b['id']];
            });

            $cards[$date] = [
                'events' => array_map(fn (array $row): array => [
                    'naslov' => $row['naslov'],
                    'vrijeme' => $row['vrijeme'],
                    'lokacija' => $row['lokacija'],
                    'url' => $row['url'],
                ], $events),
                'manifestations' => array_map(fn (array $row): array => [
                    'naziv' => $row['naziv'],
                    'period' => $row['period'],
                    'url' => $row['url'],
                ], $manifestationRows),
            ];
        }

        return $cards;
    }

    private function isActiveOnPublishedEvent(CulturalOccurrence $occurrence): bool
    {
        if ($occurrence->status === CulturalOccurrence::STATUS_POSTPONED) {
            return false;
        }

        return $occurrence->status !== CulturalOccurrence::STATUS_CANCELLED;
    }

    private function clock(mixed $value): string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        return strlen($raw) >= 5 ? substr($raw, 0, 5) : $raw;
    }

    private function dateKey(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        return Carbon::parse($raw)->format('Y-m-d');
    }
}
