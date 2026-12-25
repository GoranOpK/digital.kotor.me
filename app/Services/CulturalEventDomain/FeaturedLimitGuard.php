<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Exceptions\CulturalFeaturedLimitException;
use App\Models\CulturalEventEntry;
use Illuminate\Support\Facades\DB;

/**
 * CR-008 — najviše tri javno objavljena i aktuelna istaknuta događaja.
 * Nacrti i neaktuelni događaji ne zauzimaju slot. Nema automatskog skidanja tuđeg isticanja.
 */
final class FeaturedLimitGuard
{
    public const LOCK_NAME = 'kk:cultural-featured-limit';

    public const PUBLISHED_LIMIT_MESSAGE = 'Najviše tri događaja mogu biti istaknuta istovremeno.';

    public function acquire(): void
    {
        $row = DB::selectOne('SELECT GET_LOCK(?, 15) AS acquired', [self::LOCK_NAME]);
        if ((int) ($row->acquired ?? 0) !== 1) {
            throw new CulturalEventDomainException(
                'Isticanje je trenutno zauzeto. Pokušajte ponovo.'
            );
        }
    }

    public function release(): void
    {
        DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [self::LOCK_NAME]);
    }

    /**
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public function synchronized(callable $callback): mixed
    {
        $this->acquire();

        try {
            return $callback();
        } finally {
            $this->release();
        }
    }

    public function occupiesPublicSlot(CulturalEventEntry $entry): bool
    {
        return $entry->isPublished()
            && (bool) $entry->featured
            && $entry->isAktuelan();
    }

    public function wouldOccupyPublicSlotAfterPublish(CulturalEventEntry $entry): bool
    {
        return (bool) $entry->featured && $entry->isAktuelan();
    }

    public function currentCount(?int $exceptId = null): int
    {
        return CulturalEventEntry::currentFeaturedAktuelniCount($exceptId);
    }

    public function hasFreePublicSlot(?int $exceptId = null): bool
    {
        return $this->currentCount($exceptId) < CulturalEventEntry::MAX_FEATURED;
    }

    public function assertCanOccupyPublicSlot(CulturalEventEntry $entry, bool $forPublish): void
    {
        if ($this->hasFreePublicSlot((int) $entry->id)) {
            return;
        }

        if ($forPublish) {
            throw new CulturalFeaturedLimitException(CulturalFeaturedLimitException::PUBLISH_MESSAGE);
        }

        throw new CulturalEventDomainException(self::PUBLISHED_LIMIT_MESSAGE);
    }

    public function assertPublishWithinLimit(CulturalEventEntry $entry): void
    {
        if (! $this->wouldOccupyPublicSlotAfterPublish($entry)) {
            return;
        }

        $this->assertCanOccupyPublicSlot($entry, true);
    }
}
