<?php

namespace App\Services\CulturalManifestationDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalManifestation;

final class ManifestationLifecycleMaintenance
{
    public function __construct(
        private readonly ManifestationLifecycle $lifecycle,
        private readonly ManifestationArchiveDecision $archiveDecision,
    ) {}

    /**
     * @return array{archived: int, skipped: int}
     */
    public function archiveEligibleManifestations(int $chunkSize = 100, ?\Carbon\CarbonInterface $now = null): array
    {
        $archived = 0;
        $skipped = 0;
        $now ??= now((string) config('app.timezone'));

        CulturalManifestation::query()
            ->whereIn('status', [
                CulturalManifestation::STATUS_PUBLISHED,
                CulturalManifestation::STATUS_CANCELLED,
            ])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($manifestations) use (&$archived, &$skipped, $now): void {
                foreach ($manifestations as $manifestation) {
                    /** @var CulturalManifestation $manifestation */
                    if (! $this->archiveDecision->shouldArchive($manifestation, $now)) {
                        $skipped++;

                        continue;
                    }

                    try {
                        $this->lifecycle->archiveIfEligible($manifestation, $now);
                        $archived++;
                    } catch (CulturalEventDomainException) {
                        $skipped++;
                    }
                }
            });

        return [
            'archived' => $archived,
            'skipped' => $skipped,
        ];
    }
}

