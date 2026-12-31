<?php

namespace App\Services\CulturalManifestationDomain;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use Carbon\CarbonInterface;

/**
 * CR-021 — READ-ONLY pregled posljedica naredne periodične obrade.
 * Ne mijenja statuse, podatke ni evidenciju i ne šalje obavještenja.
 */
final class ManifestationArchivePreview
{
    public function __construct(
        private readonly ManifestationArchiveDecision $archiveDecision,
    ) {}

    /**
     * @return array{
     *     now: string,
     *     occurrences_to_finish: int,
     *     events_to_archive: list<array{id: int, title: string, status: string}>,
     *     manifestations_to_archive: list<array{id: int, title: string, status: string, reason: string}>,
     *     manifestations_held: list<array{id: int, title: string, hold: string}>
     * }
     */
    public function preview(?CarbonInterface $now = null): array
    {
        $now ??= now((string) config('app.timezone'));

        $occurrencesToFinish = 0;
        $finishIds = [];
        CulturalOccurrence::query()
            ->where('status', CulturalOccurrence::STATUS_PLANNED)
            ->orderBy('id')
            ->each(function (CulturalOccurrence $occurrence) use ($now, &$occurrencesToFinish, &$finishIds): void {
                if ($occurrence->isExpiredAt($now)) {
                    $occurrencesToFinish++;
                    $finishIds[(int) $occurrence->id] = true;
                }
            });

        $eventsToArchive = [];
        CulturalEventEntry::query()
            ->whereIn('status', [
                CulturalEventEntry::STATUS_PUBLISHED,
                CulturalEventEntry::STATUS_CANCELLED,
            ])
            ->with('occurrences')
            ->orderBy('id')
            ->each(function (CulturalEventEntry $event) use ($finishIds, &$eventsToArchive): void {
                $open = $event->occurrences->contains(function (CulturalOccurrence $occurrence) use ($finishIds): bool {
                    if ($occurrence->isPostponed()) {
                        return true;
                    }

                    return $occurrence->isPlanned() && ! isset($finishIds[(int) $occurrence->id]);
                });
                if (! $open) {
                    $eventsToArchive[] = [
                        'id' => (int) $event->id,
                        'title' => (string) $event->naslov,
                        'status' => (string) $event->status,
                    ];
                }
            });

        $manifestationsToArchive = [];
        $manifestationsHeld = [];
        CulturalManifestation::query()
            ->whereIn('status', [
                CulturalManifestation::STATUS_PUBLISHED,
                CulturalManifestation::STATUS_CANCELLED,
            ])
            ->orderBy('id')
            ->each(function (CulturalManifestation $manifestation) use ($now, &$manifestationsToArchive, &$manifestationsHeld): void {
                $decision = $this->archiveDecision->decide($manifestation, $now);
                if ($decision['hold'] !== null) {
                    $manifestationsHeld[] = [
                        'id' => (int) $manifestation->id,
                        'title' => (string) $manifestation->naziv,
                        'hold' => (string) $decision['hold'],
                    ];
                }
                if ($decision['archive']) {
                    $manifestationsToArchive[] = [
                        'id' => (int) $manifestation->id,
                        'title' => (string) $manifestation->naziv,
                        'status' => (string) $manifestation->status,
                        'reason' => (string) $decision['reason'],
                    ];
                }
            });

        return [
            'now' => $now->copy()->timezone((string) config('app.timezone'))->toDateTimeString(),
            'occurrences_to_finish' => $occurrencesToFinish,
            'events_to_archive' => $eventsToArchive,
            'manifestations_to_archive' => $manifestationsToArchive,
            'manifestations_held' => $manifestationsHeld,
        ];
    }
}
