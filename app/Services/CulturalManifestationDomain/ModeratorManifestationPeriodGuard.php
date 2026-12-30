<?php

namespace App\Services\CulturalManifestationDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;

/**
 * KK-SEC-002 — period Manifestacije sa tuđim Događajem u nacrtu ili na odobrenju mijenja samo Urednik.
 * Odluka zavisi samo od pripadnosti i statusa Događaja, bez čitanja termina.
 */
final class ModeratorManifestationPeriodGuard
{
    public const MESSAGE = 'Potrebna je intervencija urednika. Period ove manifestacije može izmijeniti samo urednik.';

    /** @var list<string> */
    public const LOCKING_EVENT_STATUSES = [
        CulturalEventEntry::STATUS_DRAFT,
        CulturalEventEntry::STATUS_PENDING_APPROVAL,
    ];

    public function __construct(private readonly int $organizerId) {}

    public function protects(CulturalManifestation $manifestation): bool
    {
        return CulturalEventEntry::query()
            ->where('manifestation_id', $manifestation->id)
            ->whereIn('status', self::LOCKING_EVENT_STATUSES)
            ->where(fn ($q) => $q->whereNull('organizer_id')->orWhere('organizer_id', '!=', $this->organizerId))
            ->exists();
    }

    /**
     * Poziva se unutar transakcije nad zaključanom Manifestacijom, prije bilo kakvog upisa.
     *
     * @param  array{period_start: ?string, period_end: ?string}  $pair
     */
    public function assertChangeAllowed(CulturalManifestation $locked, array $pair): void
    {
        $current = [
            'period_start' => $locked->period_start?->toDateString(),
            'period_end' => $locked->period_end?->toDateString(),
        ];
        if ($pair === $current) {
            return;
        }

        // Zaključano čitanje vidi posljednje potvrđeno stanje i pod REPEATABLE-READ.
        $events = CulturalEventEntry::query()
            ->where('manifestation_id', $locked->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'organizer_id', 'status']);

        foreach ($events as $event) {
            $own = $event->organizer_id !== null && (int) $event->organizer_id === $this->organizerId;
            if (! $own && in_array($event->status, self::LOCKING_EVENT_STATUSES, true)) {
                throw new CulturalEventDomainException(self::MESSAGE);
            }
        }
    }
}
