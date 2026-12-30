<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalOccurrence;

/**
 * Otisak stanja Održavanja za CR-010. Ne koristi updated_at.
 */
final class OccurrenceLifecycleFingerprint
{
    public const STALE_MESSAGE = 'Održavanje je u međuvremenu izmijenjeno. Osvježite stranicu i pokušajte ponovo.';

    /**
     * @return array{
     *     status: string,
     *     datum: string,
     *     vrijeme_od: string,
     *     vrijeme_do: string,
     *     cjelodnevno: string,
     *     location_id: string,
     *     location_manual_name: string,
     *     lifecycle_version: string
     * }
     */
    public static function fromOccurrence(CulturalOccurrence $occurrence): array
    {
        $datum = $occurrence->datum;
        $date = $datum instanceof \DateTimeInterface
            ? $datum->format('Y-m-d')
            : (string) $datum;

        return [
            'status' => (string) $occurrence->status,
            'datum' => $date,
            'vrijeme_od' => self::normalizeTime($occurrence->vrijeme_od),
            'vrijeme_do' => self::normalizeTime($occurrence->vrijeme_do),
            'cjelodnevno' => $occurrence->cjelodnevno ? '1' : '0',
            'location_id' => $occurrence->location_id !== null ? (string) (int) $occurrence->location_id : '',
            'location_manual_name' => trim((string) ($occurrence->location_manual_name ?? '')),
            'lifecycle_version' => (string) (int) ($occurrence->lifecycle_version ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $expected
     */
    public static function assertMatches(CulturalOccurrence $locked, array $expected): void
    {
        $actual = self::fromOccurrence($locked);
        $normalized = [
            'status' => (string) ($expected['status'] ?? ''),
            'datum' => (string) ($expected['datum'] ?? ''),
            'vrijeme_od' => self::normalizeTime($expected['vrijeme_od'] ?? null),
            'vrijeme_do' => self::normalizeTime($expected['vrijeme_do'] ?? null),
            'cjelodnevno' => ! empty($expected['cjelodnevno']) && (string) $expected['cjelodnevno'] !== '0' ? '1' : '0',
            'location_id' => isset($expected['location_id']) && $expected['location_id'] !== '' && $expected['location_id'] !== null
                ? (string) (int) $expected['location_id']
                : '',
            'location_manual_name' => trim((string) ($expected['location_manual_name'] ?? '')),
            'lifecycle_version' => (string) (int) ($expected['lifecycle_version'] ?? 0),
        ];

        if ($actual !== $normalized) {
            throw new CulturalEventDomainException(self::STALE_MESSAGE);
        }
    }

    public static function bump(CulturalOccurrence $occurrence): void
    {
        $occurrence->lifecycle_version = (int) ($occurrence->lifecycle_version ?? 0) + 1;
    }

    private static function normalizeTime(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $raw, $m) !== 1) {
            return $raw;
        }

        return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : 0);
    }
}
