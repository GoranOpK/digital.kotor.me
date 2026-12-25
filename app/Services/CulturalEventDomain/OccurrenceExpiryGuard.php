<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * CR-013 — centralizovana zabrana isteklih termina.
 * Istek koristi isključivo CulturalOccurrence::expiresAt() / isExpiredAt().
 */
final class OccurrenceExpiryGuard
{
    public const EXPIRED_TERMIN_MESSAGE = 'Održavanje kojem je vrijeme isteklo nije dozvoljeno.';

    public const EXPIRED_KEEP_MESSAGE = 'Isteklo održavanje ne može se mijenjati dok zadržava istekli termin.';

    public const RESCHEDULE_EXPIRED_MESSAGE = 'Pomjeranje ili ponovno zakazivanje na istekli termin nije dozvoljeno.';

    public const NO_PUBLISHABLE_MESSAGE = 'Za slanje na odobrenje ili direktnu objavu potrebno je najmanje jedno planirano održavanje koje je u toku ili predstoji.';

    public function now(): CarbonInterface
    {
        return now((string) config('app.timezone'));
    }

    public function todayDate(): string
    {
        return $this->now()->toDateString();
    }

    /**
     * @param  array{datum: string, vrijeme_od?: ?string, vrijeme_do?: ?string, cjelodnevno?: bool}  $normalized
     */
    public function payloadIsExpired(array $normalized, ?CarbonInterface $now = null): bool
    {
        return $this->occurrenceFromPayload($normalized)->isExpiredAt($now ?? $this->now());
    }

    /**
     * @param  array{datum: string, vrijeme_od?: ?string, vrijeme_do?: ?string, cjelodnevno?: bool}  $normalized
     */
    public function assertNewTerminAllowed(array $normalized, ?CarbonInterface $now = null): void
    {
        if ($this->payloadIsExpired($normalized, $now)) {
            throw new CulturalEventDomainException(self::EXPIRED_TERMIN_MESSAGE);
        }
    }

    /**
     * @param  list<array{datum: string, vrijeme_od?: ?string, vrijeme_do?: ?string, cjelodnevno?: bool}>  $rows
     */
    public function assertNoneExpired(array $rows, ?CarbonInterface $now = null): void
    {
        $now ??= $this->now();
        foreach ($rows as $row) {
            $this->assertNewTerminAllowed($row, $now);
        }
    }

    /**
     * @param  array{datum: string, vrijeme_od?: ?string, vrijeme_do?: ?string, cjelodnevno?: bool}  $normalized
     */
    public function assertOccurrenceUpdateAllowed(
        CulturalOccurrence $occurrence,
        array $normalized,
        ?CarbonInterface $now = null,
    ): void {
        $now ??= $this->now();
        if (! $this->payloadIsExpired($normalized, $now)) {
            return;
        }

        if ($occurrence->isExpiredAt($now)) {
            throw new CulturalEventDomainException(self::EXPIRED_KEEP_MESSAGE);
        }

        throw new CulturalEventDomainException(self::RESCHEDULE_EXPIRED_MESSAGE);
    }

    /**
     * @param  array{datum: string, vrijeme_od?: ?string, vrijeme_do?: ?string, cjelodnevno?: bool}  $normalized
     */
    public function assertRescheduleAllowed(array $normalized, ?CarbonInterface $now = null): void
    {
        if ($this->payloadIsExpired($normalized, $now)) {
            throw new CulturalEventDomainException(self::RESCHEDULE_EXPIRED_MESSAGE);
        }
    }

    public function hasPublishableOccurrence(CulturalEventEntry $entry, ?CarbonInterface $now = null): bool
    {
        $now ??= $this->now();

        foreach ($this->occurrencesOf($entry) as $occurrence) {
            if ($occurrence->status === CulturalOccurrence::STATUS_PLANNED && ! $occurrence->isExpiredAt($now)) {
                return true;
            }
        }

        return false;
    }

    public function assertHasPublishableOccurrence(CulturalEventEntry $entry, ?CarbonInterface $now = null): void
    {
        if (! $this->hasPublishableOccurrence($entry, $now)) {
            throw new CulturalEventDomainException(self::NO_PUBLISHABLE_MESSAGE);
        }
    }

    /**
     * @param  array{datum: string, vrijeme_od?: ?string, vrijeme_do?: ?string, cjelodnevno?: bool}  $normalized
     */
    public function occurrenceFromPayload(array $normalized): CulturalOccurrence
    {
        $occurrence = new CulturalOccurrence;
        $occurrence->datum = $normalized['datum'];
        $occurrence->vrijeme_od = $normalized['vrijeme_od'] ?? null;
        $occurrence->vrijeme_do = $normalized['vrijeme_do'] ?? null;
        $occurrence->cjelodnevno = (bool) ($normalized['cjelodnevno'] ?? false);

        return $occurrence;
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
