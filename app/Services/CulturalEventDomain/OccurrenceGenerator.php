<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jednokratni generator Održavanja (CR-007 / TS-004 §16).
 * Priprema ne upisuje. Upis radi confirm() ili generate().
 */
final class OccurrenceGenerator
{
    public const TYPE_DAILY = 'daily';

    public const TYPE_WEEKLY = 'weekly';

    public const TYPE_MONTHLY = 'monthly';

    public const TYPES = [
        self::TYPE_DAILY,
        self::TYPE_WEEKLY,
        self::TYPE_MONTHLY,
    ];

    public const MAX_COUNT = 100;

    public function __construct(
        private readonly OccurrenceWriter $occurrenceWriter,
        private readonly ManifestationPeriodConsistency $periodConsistency,
        private readonly OccurrenceExpiryGuard $expiryGuard,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return Collection<int, CulturalOccurrence>
     */
    public function generate(CulturalEventEntry $entry, array $input): Collection
    {
        $rows = $this->preview($input, $entry);

        return $this->confirm($entry, $rows);
    }

    /**
     * Priprema raspored bez upisa u bazu.
     *
     * @param  array<string, mixed>  $input
     * @return list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}>
     */
    public function preview(array $input, ?CulturalEventEntry $entry = null, ?int $manifestationId = null): array
    {
        $rows = $this->buildRows($input);

        if ($entry !== null) {
            if (! $entry->isDraft()) {
                throw new CulturalEventDomainException(
                    'Generator Održavanja je dostupan isključivo dok je Događaj Nacrt.'
                );
            }
            $this->assertNoExistingDuplicates($entry, $rows);
            $manifestationId = $entry->manifestation_id !== null ? (int) $entry->manifestation_id : null;
        }

        $this->assertPeriod($entry, $manifestationId, $rows);
        $this->expiryGuard->assertNoneExpired($rows);

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return Collection<int, CulturalOccurrence>
     */
    public function confirm(CulturalEventEntry $entry, array $rows): Collection
    {
        $normalized = $this->normalizePreparedRows($rows);

        return DB::transaction(function () use ($entry, $normalized) {
            $expectedManifestationId = $entry->manifestation_id !== null ? (int) $entry->manifestation_id : null;
            $lockedManifestation = $this->periodConsistency->lockManifestationById($expectedManifestationId);

            /** @var CulturalEventEntry|null $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new CulturalEventDomainException('Događaj ne postoji.');
            }

            $this->periodConsistency->assertSameManifestation($locked, $expectedManifestationId);

            if (! $locked->isDraft()) {
                throw new CulturalEventDomainException(
                    'Generator Održavanja je dostupan isključivo dok je Događaj Nacrt.'
                );
            }

            /** @var Collection<int, CulturalOccurrence> $existing */
            $existing = CulturalOccurrence::query()
                ->where('event_entry_id', $locked->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $this->assertNoExistingDuplicates($locked, $normalized, $existing);
            if ($lockedManifestation !== null) {
                $lockedManifestation->refresh();
            }
            $this->expiryGuard->assertNoneExpired($normalized);
            foreach ($normalized as $row) {
                $this->periodConsistency->assertDatumAllowed($locked, $row['datum']);
            }

            $created = collect();
            foreach ($normalized as $row) {
                $created->push($this->occurrenceWriter->create($locked, $row));
            }

            return $created;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}>
     */
    public function normalizePreparedRows(array $rows): array
    {
        if ($rows === []) {
            throw new CulturalEventDomainException('Pripremljeni raspored nema nijedno Održavanje.');
        }
        if (count($rows) > self::MAX_COUNT) {
            throw new CulturalEventDomainException(
                'Jedna operacija generatora može kreirati najviše '.self::MAX_COUNT.' Održavanja.'
            );
        }

        $normalized = [];
        $seen = [];
        foreach ($rows as $row) {
            $item = $this->occurrenceWriter->normalizeAndValidate($row);
            $fp = $this->fingerprint(
                $item['datum'],
                $item['vrijeme_od'],
                $item['vrijeme_do'],
                $item['cjelodnevno'],
                $item['location_id'],
                $item['location_manual_name'],
            );
            if (isset($seen[$fp])) {
                throw new CulturalEventDomainException(
                    'Generator ne smije kreirati potpuno identična Održavanja u istoj operaciji.'
                );
            }
            $seen[$fp] = true;
            $normalized[] = $item;
        }

        $this->expiryGuard->assertNoneExpired($normalized);

        return $normalized;
    }

    /**
     * @return list<string> Y-m-d
     */
    public function computeDates(string $type, Carbon $start, ?int $count, ?Carbon $end): array
    {
        $dates = [];

        if ($count !== null) {
            for ($i = 0; $i < $count; $i++) {
                $dates[] = $this->nthDate($type, $start, $i)->toDateString();
            }

            return $dates;
        }

        /** @var Carbon $end */
        for ($i = 0; ; $i++) {
            $cursor = $this->nthDate($type, $start, $i);
            if ($cursor->gt($end)) {
                break;
            }
            $dates[] = $cursor->toDateString();
            if (count($dates) > self::MAX_COUNT) {
                return $dates;
            }
        }

        return $dates;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}>
     */
    private function buildRows(array $input): array
    {
        $type = (string) ($input['recurrence_type'] ?? '');
        if (! in_array($type, self::TYPES, true)) {
            throw new CulturalEventDomainException(
                'Tip ponavljanja mora biti dnevno, sedmično ili mjesečno.'
            );
        }

        $hasCount = array_key_exists('count', $input) && $input['count'] !== null && $input['count'] !== '';
        $hasEnd = array_key_exists('end_date', $input) && $input['end_date'] !== null && $input['end_date'] !== '';

        if ($hasCount === $hasEnd) {
            throw new CulturalEventDomainException(
                'Zadajte tačno jedan završetak: broj Održavanja ili krajnji datum.'
            );
        }

        $tz = (string) config('app.timezone');

        try {
            $start = Carbon::parse((string) $input['start_date'], $tz)->startOfDay();
        } catch (\Throwable) {
            throw new CulturalEventDomainException('Početni datum nije validan.');
        }

        $slots = $this->normalizeSlots($input);
        $slotCount = count($slots);
        $planned = [];

        if ($hasCount) {
            $count = (int) $input['count'];
            if ($count < 1 || $count > self::MAX_COUNT) {
                throw new CulturalEventDomainException(
                    'Broj Održavanja mora biti između 1 i '.self::MAX_COUNT.'.'
                );
            }

            for ($i = 0; $i < $count; $i++) {
                $dateIndex = intdiv($i, $slotCount);
                $slot = $slots[$i % $slotCount];
                $planned[] = ['datum' => $this->nthDate($type, $start, $dateIndex)->toDateString()] + $slot;
            }
        } else {
            try {
                $end = Carbon::parse((string) $input['end_date'], $tz)->startOfDay();
            } catch (\Throwable) {
                throw new CulturalEventDomainException('Krajnji datum nije validan.');
            }
            if ($end->lt($start)) {
                throw new CulturalEventDomainException(
                    'Krajnji datum ne može biti prije početnog datuma.'
                );
            }

            $dates = $this->computeDates($type, $start, null, $end);
            if ($dates === []) {
                throw new CulturalEventDomainException('Generator nije proizveo nijedan termin.');
            }
            if ((count($dates) * $slotCount) > self::MAX_COUNT) {
                throw new CulturalEventDomainException(
                    'Jedna operacija generatora može kreirati najviše '.self::MAX_COUNT.' Održavanja.'
                );
            }

            foreach ($dates as $datum) {
                foreach ($slots as $slot) {
                    $planned[] = ['datum' => $datum] + $slot;
                }
            }
        }

        return $this->normalizePreparedRows($planned);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}>
     */
    private function normalizeSlots(array $input): array
    {
        $rawSlots = $input['slots'] ?? null;
        if (! is_array($rawSlots) || $rawSlots === []) {
            $rawSlots = [[
                'vrijeme_od' => $input['vrijeme_od'] ?? null,
                'vrijeme_do' => $input['vrijeme_do'] ?? null,
                'cjelodnevno' => (bool) ($input['cjelodnevno'] ?? false),
                'location_id' => $input['location_id'] ?? null,
                'location_manual_name' => $input['location_manual_name'] ?? null,
            ]];
        }

        $slots = [];
        foreach ($rawSlots as $slot) {
            if (! is_array($slot)) {
                throw new CulturalEventDomainException('Termin generatora nije ispravan.');
            }
            $normalized = $this->occurrenceWriter->normalizeAndValidate([
                'datum' => '2000-01-01',
                'vrijeme_od' => $slot['vrijeme_od'] ?? null,
                'vrijeme_do' => $slot['vrijeme_do'] ?? null,
                'cjelodnevno' => (bool) ($slot['cjelodnevno'] ?? false),
                'location_id' => $slot['location_id'] ?? null,
                'location_manual_name' => $slot['location_manual_name'] ?? null,
            ]);
            $slots[] = [
                'vrijeme_od' => $normalized['vrijeme_od'],
                'vrijeme_do' => $normalized['vrijeme_do'],
                'cjelodnevno' => $normalized['cjelodnevno'],
                'location_id' => $normalized['location_id'],
                'location_manual_name' => $normalized['location_manual_name'],
            ];
        }

        return $slots;
    }

    /**
     * @param  list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}>  $rows
     * @param  Collection<int, CulturalOccurrence>|null  $existing
     */
    private function assertNoExistingDuplicates(CulturalEventEntry $entry, array $rows, ?Collection $existing = null): void
    {
        $existing ??= CulturalOccurrence::query()
            ->where('event_entry_id', $entry->id)
            ->orderBy('id')
            ->get();

        $batch = [];
        foreach ($rows as $row) {
            $batch[$this->fingerprint(
                $row['datum'],
                $row['vrijeme_od'],
                $row['vrijeme_do'],
                $row['cjelodnevno'],
                $row['location_id'],
                $row['location_manual_name'],
            )] = true;
        }

        foreach ($existing as $occurrence) {
            if (isset($batch[$this->fingerprintFromOccurrence($occurrence)])) {
                throw new CulturalEventDomainException(
                    'Generator ne smije kreirati potpuno identično postojeće Održavanje.'
                );
            }
        }
    }

    /**
     * @param  list<array{datum: string}>  $rows
     */
    private function assertPeriod(?CulturalEventEntry $entry, ?int $manifestationId, array $rows): void
    {
        $probe = $entry ?? new CulturalEventEntry(['manifestation_id' => $manifestationId]);
        if ($entry === null) {
            $probe->manifestation_id = $manifestationId;
        }

        foreach ($rows as $row) {
            $this->periodConsistency->assertDatumAllowed($probe, $row['datum']);
        }
    }

    private function nthDate(string $type, Carbon $start, int $index): Carbon
    {
        return match ($type) {
            self::TYPE_DAILY => $start->copy()->addDays($index),
            self::TYPE_WEEKLY => $start->copy()->addWeeks($index),
            self::TYPE_MONTHLY => $this->nthMonthlyDate($start, $index),
            default => throw new CulturalEventDomainException('Nepoznat tip ponavljanja.'),
        };
    }

    private function nthMonthlyDate(Carbon $start, int $index): Carbon
    {
        $originalDay = (int) $start->day;
        $monthStart = $start->copy()->startOfMonth()->addMonths($index);
        $day = min($originalDay, $monthStart->daysInMonth);

        return $monthStart->day($day)->startOfDay();
    }

    private function fingerprintFromOccurrence(CulturalOccurrence $occurrence): string
    {
        $datum = $occurrence->datum instanceof Carbon
            ? $occurrence->datum->toDateString()
            : Carbon::parse((string) $occurrence->datum)->toDateString();

        return $this->fingerprint(
            $datum,
            $occurrence->vrijeme_od,
            $occurrence->vrijeme_do,
            (bool) $occurrence->cjelodnevno,
            $occurrence->location_id !== null ? (int) $occurrence->location_id : null,
            $occurrence->location_manual_name,
        );
    }

    private function fingerprint(
        string $datum,
        ?string $vrijemeOd,
        ?string $vrijemeDo,
        bool $cjelodnevno,
        ?int $locationId,
        ?string $manualName,
    ): string {
        $manual = $manualName !== null ? trim($manualName) : '';
        $manual = $manual === '' ? null : $manual;

        $locationKey = $locationId !== null
            ? 'id:'.$locationId
            : 'manual:'.(string) $manual;

        return implode('|', [
            $datum,
            $vrijemeOd ?? '',
            $vrijemeDo ?? '',
            $cjelodnevno ? '1' : '0',
            $locationKey,
        ]);
    }
}
