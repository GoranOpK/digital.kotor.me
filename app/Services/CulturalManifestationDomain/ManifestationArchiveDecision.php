<?php

namespace App\Services\CulturalManifestationDomain;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * CR-021 — odluka o automatskom arhiviranju. Odvojena od javno prikazanog perioda.
 */
final class ManifestationArchiveDecision
{
    public const HOLD_POSTPONED = 'postponed';

    public const HOLD_PENDING = 'pending_approval';

    public function __construct(
        private readonly ManifestationPeriodCalculator $periodCalculator,
    ) {}

    /**
     * @return array{
     *     archive: bool,
     *     hold: ?string,
     *     deadline: ?CarbonInterface,
     *     reason: string
     * }
     */
    public function decide(CulturalManifestation $manifestation, ?CarbonInterface $now = null): array
    {
        $now ??= now((string) config('app.timezone'));

        if (! in_array($manifestation->status, [
            CulturalManifestation::STATUS_PUBLISHED,
            CulturalManifestation::STATUS_CANCELLED,
        ], true)) {
            return $this->result(false, null, null, 'not_eligible');
        }

        if ($this->periodCalculator->hasCompleteManualPeriod($manifestation)) {
            $period = $this->periodCalculator->calculate($manifestation);
            $expired = $this->periodCalculator->hasExpiredPeriod($period, $now);

            return $this->result($expired, null, $period['end'] ?? null, $expired ? 'manual_expired' : 'manual_open');
        }

        if ($manifestation->status === CulturalManifestation::STATUS_PUBLISHED) {
            $hold = $this->publishedHold($manifestation, $now);
            if ($hold !== null) {
                return $this->result(false, $hold, null, 'waiting');
            }
        }

        $period = $this->periodCalculator->calculate($manifestation);
        if ($period !== null) {
            $expired = $this->periodCalculator->hasExpiredPeriod($period, $now);

            return $this->result($expired, null, $period['end'], $expired ? 'period_expired' : 'period_open');
        }

        $fallback = $manifestation->status === CulturalManifestation::STATUS_CANCELLED
            ? $this->cancelledFallbackDeadline($manifestation)
            : $this->publishedCancelledProgramDeadline($manifestation);

        if ($fallback !== null) {
            $expired = Carbon::parse($now)->greaterThan($fallback);

            return $this->result($expired, null, $fallback, $expired ? 'fallback_expired' : 'fallback_open');
        }

        if (! $this->periodCalculator->hasAnyPublicOccurrenceDate($manifestation)) {
            return $this->result(true, null, null, 'no_public_dates');
        }

        return $this->result(false, null, null, 'unresolved');
    }

    public function shouldArchive(CulturalManifestation $manifestation, ?CarbonInterface $now = null): bool
    {
        return $this->decide($manifestation, $now)['archive'];
    }

    private function publishedHold(CulturalManifestation $manifestation, CarbonInterface $now): ?string
    {
        $events = CulturalEventEntry::query()
            ->where('manifestation_id', $manifestation->id)
            ->whereIn('status', [
                CulturalEventEntry::STATUS_PUBLISHED,
                CulturalEventEntry::STATUS_PENDING_APPROVAL,
            ])
            ->with('occurrences')
            ->get();

        foreach ($events as $event) {
            if ($event->status === CulturalEventEntry::STATUS_PUBLISHED
                && $event->occurrences->contains(fn (CulturalOccurrence $occurrence): bool => $occurrence->isPostponed())) {
                return self::HOLD_POSTPONED;
            }
        }

        foreach ($events as $event) {
            if ($event->status !== CulturalEventEntry::STATUS_PENDING_APPROVAL) {
                continue;
            }

            $hasOpenTerm = $event->occurrences->contains(
                fn (CulturalOccurrence $occurrence): bool => $occurrence->isPlanned() && ! $occurrence->isExpiredAt($now)
            );
            if ($hasOpenTerm) {
                return self::HOLD_PENDING;
            }
        }

        return null;
    }

    private function publishedCancelledProgramDeadline(CulturalManifestation $manifestation): ?CarbonInterface
    {
        $window = $this->periodCalculator->cancelledProgramWindow($manifestation);

        return $window['end'] ?? null;
    }

    private function cancelledFallbackDeadline(CulturalManifestation $manifestation): ?CarbonInterface
    {
        $window = $this->periodCalculator->cancelledProgramWindow($manifestation);
        if ($window !== null) {
            return $window['end'];
        }

        return null;
    }

    /**
     * @return array{archive: bool, hold: ?string, deadline: ?CarbonInterface, reason: string}
     */
    private function result(bool $archive, ?string $hold, ?CarbonInterface $deadline, string $reason): array
    {
        return [
            'archive' => $archive,
            'hold' => $hold,
            'deadline' => $deadline,
            'reason' => $reason,
        ];
    }
}
