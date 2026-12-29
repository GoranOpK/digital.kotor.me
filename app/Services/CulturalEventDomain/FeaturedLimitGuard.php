<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * CR-008 / CR-020 — najviše tri javno istaknuta događaja.
 * Slot i podobnost prate javni prikaz: objavljen + neisteklo Planirano održavanje.
 * Nacrti i nepodobni događaji ne zauzimaju slot. Javna mjesta dodjeljuje dinamičko rangiranje podobnih odluka.
 */
final class FeaturedLimitGuard
{
    public const LOCK_NAME = 'kk:cultural-featured-limit';

    public const PUBLISHED_LIMIT_MESSAGE = 'Najviše tri događaja mogu biti istaknuta istovremeno.';

    private bool $held = false;

    private bool $releaseWhenOuterTransactionEnds = false;

    private bool $transactionListenersRegistered = false;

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
     * Drži zajednički ključ do završetka stvarne transakcije, uključujući commit ili rollback.
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public function synchronized(callable $callback): mixed
    {
        if ($this->held) {
            return $callback();
        }

        $this->acquire();
        $this->held = true;
        $this->releaseWhenOuterTransactionEnds = false;
        $ownsTransaction = DB::transactionLevel() === 0;

        try {
            if ($ownsTransaction) {
                return DB::transaction($callback);
            }

            return $callback();
        } finally {
            if ($ownsTransaction || DB::transactionLevel() === 0) {
                $this->releaseHeld();
            } else {
                $this->scheduleReleaseWhenOuterTransactionEnds();
            }
        }
    }

    public function occupiesPublicSlot(CulturalEventEntry $entry): bool
    {
        return (bool) $entry->featured && $entry->isPubliclyFeatureEligible();
    }

    public function currentCount(?int $exceptId = null): int
    {
        return CulturalEventEntry::currentPubliclyFeaturedCount($exceptId);
    }

    public function hasFreePublicSlot(?int $exceptId = null): bool
    {
        return $this->currentCount($exceptId) < CulturalEventEntry::MAX_FEATURED;
    }

    private function scheduleReleaseWhenOuterTransactionEnds(): void
    {
        $this->releaseWhenOuterTransactionEnds = true;
        $this->ensureTransactionListeners();
    }

    private function ensureTransactionListeners(): void
    {
        if ($this->transactionListenersRegistered) {
            return;
        }

        $this->transactionListenersRegistered = true;

        Event::listen(TransactionCommitted::class, function (TransactionCommitted $event): void {
            $this->releaseIfOuterTransactionEnded($event->connectionName);
        });
        Event::listen(TransactionRolledBack::class, function (TransactionRolledBack $event): void {
            $this->releaseIfOuterTransactionEnded($event->connectionName);
        });
    }

    private function releaseIfOuterTransactionEnded(?string $connectionName): void
    {
        if (! $this->held || ! $this->releaseWhenOuterTransactionEnds) {
            return;
        }

        if ($connectionName !== null && $connectionName !== DB::connection()->getName()) {
            return;
        }

        if (DB::connection()->transactionLevel() === 0) {
            $this->releaseHeld();
        }
    }

    private function releaseHeld(): void
    {
        if (! $this->held) {
            return;
        }

        $this->held = false;
        $this->releaseWhenOuterTransactionEnds = false;
        $this->release();
    }
}
