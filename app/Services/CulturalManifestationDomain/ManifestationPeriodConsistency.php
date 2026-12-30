<?php

namespace App\Services\CulturalManifestationDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Support\Carbon;

/**
 * Jedini izvor provjere ručnog perioda manifestacije.
 * Redoslijed brava: manifestacije po id, pa prijedlog, pa događaji po id, pa održavanja po id.
 */
final class ManifestationPeriodConsistency
{
    public const MEMBERSHIP_CHANGED = 'Pripadnost događaja je u međuvremenu promijenjena. Pokušajte ponovo.';

    /** @var list<string> */
    private const PARTICIPATING_EVENT_STATUSES = [
        CulturalEventEntry::STATUS_DRAFT,
        CulturalEventEntry::STATUS_PENDING_APPROVAL,
        CulturalEventEntry::STATUS_PUBLISHED,
    ];

    /** @var list<string> */
    private const EXCLUDED_OCCURRENCE_STATUSES = [
        CulturalOccurrence::STATUS_CANCELLED,
        CulturalOccurrence::STATUS_POSTPONED,
    ];

    public function hasManualPair(CulturalManifestation $manifestation): bool
    {
        return $this->dateOnly($manifestation->period_start) !== null
            && $this->dateOnly($manifestation->period_end) !== null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{period_start: ?string, period_end: ?string}|null
     */
    public function pairFromPayload(array $data): ?array
    {
        $hasStart = array_key_exists('period_start', $data);
        $hasEnd = array_key_exists('period_end', $data);
        if (! $hasStart && ! $hasEnd) {
            return null;
        }

        return $this->validatedPair(
            $hasStart ? $data['period_start'] : null,
            $hasEnd ? $data['period_end'] : null,
        );
    }

    /**
     * @return array{period_start: ?string, period_end: ?string}
     */
    public function validatedPair(mixed $start, mixed $end): array
    {
        $start = $this->blankToNull($start);
        $end = $this->blankToNull($end);

        if ($start === null && $end === null) {
            return ['period_start' => null, 'period_end' => null];
        }

        if ($start === null || $end === null) {
            throw new CulturalEventDomainException('Ručni period mora imati i početak i završetak.');
        }

        $start = $this->requireDate($start);
        $end = $this->requireDate($end);
        if ($end < $start) {
            throw new CulturalEventDomainException('Završetak perioda ne može biti prije početka.');
        }

        return ['period_start' => $start, 'period_end' => $end];
    }

    /**
     * @return list<array{occurrence_id: int, event_entry_id: int, datum: string}>
     */
    public function conflicts(CulturalManifestation $manifestation): array
    {
        if (! $this->hasManualPair($manifestation)) {
            return [];
        }

        $start = $this->dateOnly($manifestation->period_start);
        $end = $this->dateOnly($manifestation->period_end);
        $entryTable = (new CulturalEventEntry)->getTable();
        $occurrenceTable = (new CulturalOccurrence)->getTable();

        return CulturalOccurrence::query()
            ->from($occurrenceTable)
            ->join($entryTable, "{$entryTable}.id", '=', "{$occurrenceTable}.event_entry_id")
            ->where("{$entryTable}.manifestation_id", $manifestation->id)
            ->whereIn("{$entryTable}.status", self::PARTICIPATING_EVENT_STATUSES)
            ->whereNotIn("{$occurrenceTable}.status", self::EXCLUDED_OCCURRENCE_STATUSES)
            ->where(function ($query) use ($occurrenceTable, $start, $end): void {
                $query->where("{$occurrenceTable}.datum", '<', $start)
                    ->orWhere("{$occurrenceTable}.datum", '>', $end);
            })
            ->orderBy("{$occurrenceTable}.id")
            ->get([
                "{$occurrenceTable}.id as occurrence_id",
                "{$occurrenceTable}.event_entry_id",
                "{$occurrenceTable}.datum",
            ])
            ->map(fn (CulturalOccurrence $occurrence): array => [
                'occurrence_id' => (int) $occurrence->getAttribute('occurrence_id'),
                'event_entry_id' => (int) $occurrence->event_entry_id,
                'datum' => $this->dateOnly($occurrence->datum) ?? '',
            ])
            ->all();
    }

    public function assertPublishable(CulturalManifestation $manifestation): void
    {
        if ($this->conflicts($manifestation) === []) {
            return;
        }

        throw new CulturalEventDomainException(
            'Manifestacija ima termine van ručno definisanog perioda i ne može biti poslata na odobrenje ni objavljena.'
        );
    }

    public function assertEventFits(CulturalManifestation $manifestation, CulturalEventEntry $entry): void
    {
        if (! $manifestation->isPublished() || ! $this->hasManualPair($manifestation)) {
            return;
        }

        if (! in_array($entry->status, self::PARTICIPATING_EVENT_STATUSES, true)) {
            return;
        }

        $this->assertDatumListInside($manifestation, $this->participatingDates((int) $entry->id));
    }

    public function assertDatumAllowed(CulturalEventEntry $entry, mixed $datum): void
    {
        if ($entry->manifestation_id === null) {
            return;
        }

        $manifestation = CulturalManifestation::query()->find($entry->manifestation_id);
        if (! $manifestation instanceof CulturalManifestation
            || ! $manifestation->isPublished()
            || ! $this->hasManualPair($manifestation)
        ) {
            return;
        }

        $date = $this->requireDate($datum);
        $this->assertDatumListInside($manifestation, [$date]);
    }

    public function lockManifestationById(?int $id): ?CulturalManifestation
    {
        if ($id === null || $id <= 0) {
            return null;
        }

        $locked = CulturalManifestation::query()->whereKey($id)->lockForUpdate()->first();
        if (! $locked instanceof CulturalManifestation) {
            throw new CulturalEventDomainException(self::MEMBERSHIP_CHANGED);
        }

        return $locked;
    }

    /**
     * @param  list<int|null>  $ids
     */
    public function lockManifestationsByIds(array $ids): void
    {
        $sorted = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $ids),
            static fn (int $id): bool => $id > 0,
        )));
        sort($sorted, SORT_NUMERIC);

        foreach ($sorted as $id) {
            $this->lockManifestationById($id);
        }
    }

    public function lockEventForWrite(int $eventId): CulturalEventEntry
    {
        $peek = CulturalEventEntry::query()->whereKey($eventId)->first();
        if (! $peek instanceof CulturalEventEntry) {
            throw new CulturalEventDomainException('Događaj ne postoji.');
        }

        $expected = $peek->manifestation_id !== null ? (int) $peek->manifestation_id : null;
        $this->lockManifestationById($expected);

        $entry = CulturalEventEntry::query()->whereKey($eventId)->lockForUpdate()->firstOrFail();
        $this->assertSameManifestation($entry, $expected);

        return $entry;
    }

    public function lockLinkedGraph(int $manifestationId): void
    {
        $eventIds = CulturalEventEntry::query()
            ->where('manifestation_id', $manifestationId)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $this->lockOccurrencesOfEvents($eventIds);
    }

    /**
     * @param  list<int>  $eventIds
     */
    public function lockOccurrencesOfEvents(array $eventIds): void
    {
        $ids = array_values(array_unique(array_map(static fn ($id): int => (int) $id, $eventIds)));
        sort($ids, SORT_NUMERIC);
        if ($ids === []) {
            return;
        }

        CulturalOccurrence::query()
            ->whereIn('event_entry_id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
    }

    public function assertSameManifestation(CulturalEventEntry $entry, ?int $expectedManifestationId): void
    {
        $actual = $entry->manifestation_id !== null ? (int) $entry->manifestation_id : null;
        if ($actual !== $expectedManifestationId) {
            throw new CulturalEventDomainException(self::MEMBERSHIP_CHANGED);
        }
    }

    /**
     * @param  list<string>  $dates
     */
    private function assertDatumListInside(CulturalManifestation $manifestation, array $dates): void
    {
        $start = $this->dateOnly($manifestation->period_start);
        $end = $this->dateOnly($manifestation->period_end);
        foreach ($dates as $date) {
            if ($date < $start || $date > $end) {
                throw new CulturalEventDomainException(
                    'Termin je van ručno definisanog perioda objavljene manifestacije.'
                );
            }
        }
    }

    /**
     * @return list<string>
     */
    private function participatingDates(int $eventId): array
    {
        return CulturalOccurrence::query()
            ->where('event_entry_id', $eventId)
            ->whereNotIn('status', self::EXCLUDED_OCCURRENCE_STATUSES)
            ->orderBy('id')
            ->pluck('datum')
            ->map(fn (mixed $datum): string => $this->dateOnly($datum) ?? '')
            ->filter(static fn (string $datum): bool => $datum !== '')
            ->values()
            ->all();
    }

    private function blankToNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function requireDate(mixed $value): string
    {
        $text = $this->blankToNull($value);
        $parsed = $text !== null ? DateTimeImmutable::createFromFormat('!Y-m-d', $text) : false;
        if ($text === null || $parsed === false || $parsed->format('Y-m-d') !== $text) {
            throw new CulturalEventDomainException('Datum perioda nije validan.');
        }

        return $text;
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
        if ($text === '') {
            return null;
        }

        return Carbon::parse($text)->toDateString();
    }
}
