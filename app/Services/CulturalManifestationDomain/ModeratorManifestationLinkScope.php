<?php

namespace App\Services\CulturalManifestationDomain;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\User;
use App\Support\CulturalPortalAccess;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * KK-SEC-002 — obuhvat moderatorskih izmjena veza Događaj–Manifestacija.
 * Događaj i sve uključene Manifestacije moraju pripadati istom aktivnom Organizatoru.
 * Nepostojeći i tuđi zapis daju isti odgovor, bez otkrivanja podataka.
 */
final class ModeratorManifestationLinkScope
{
    public function __construct(
        private readonly User $actor,
        private readonly int $organizerId,
    ) {}

    public function assertOrganizer(mixed $organizerId): void
    {
        if ($organizerId === null || (int) $organizerId !== $this->organizerId) {
            $this->deny();
        }
    }

    /**
     * Prethodna provjera bez zaključavanja. Konačna odluka je lockGrant().
     */
    public function assertGrant(): void
    {
        $organizer = CulturalOrganizer::query()->find($this->organizerId);
        if (! $organizer instanceof CulturalOrganizer
            || ! CulturalPortalAccess::canModerateOrganizer($this->actor, $organizer)
        ) {
            $this->deny();
        }
    }

    /**
     * Poziva se unutar transakcije. Redosljed: Organizator pa ovlašćenje,
     * kao u ModeratorRequestDecisionService. Opoziv čeka kraj transakcije.
     */
    public function lockGrant(): void
    {
        $organizer = CulturalOrganizer::query()->whereKey($this->organizerId)->sharedLock()->first();
        if (! $organizer instanceof CulturalOrganizer || ! $organizer->isActive()) {
            $this->deny();
        }

        $granted = CulturalModeratorAuthorization::query()
            ->where('user_id', $this->actor->id)
            ->where('organizer_id', $this->organizerId)
            ->where('status', CulturalModeratorAuthorization::STATUS_ACTIVE)
            ->sharedLock()
            ->exists();

        $actor = User::query()->find($this->actor->id);
        if (! $granted || ! CulturalPortalAccess::isPlatformUserActive($actor)) {
            $this->deny();
        }
    }

    public function covers(CulturalEventEntry|CulturalManifestation|null $record): bool
    {
        return $record !== null
            && $record->organizer_id !== null
            && (int) $record->organizer_id === $this->organizerId;
    }

    public function assertCovers(CulturalEventEntry|CulturalManifestation|null $record): void
    {
        if (! $this->covers($record)) {
            $this->deny();
        }
    }

    /**
     * @param  list<int>  $eventIds
     */
    public function assertCoversEventIds(array $eventIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $eventIds)));
        if ($ids === []) {
            return;
        }

        $covered = CulturalEventEntry::query()
            ->whereIn('id', $ids)
            ->where('organizer_id', $this->organizerId)
            ->count();

        if ($covered !== count($ids)) {
            $this->deny();
        }
    }

    private function deny(): never
    {
        throw new AuthorizationException;
    }
}
