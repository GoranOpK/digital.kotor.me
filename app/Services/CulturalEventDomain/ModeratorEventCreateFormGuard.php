<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\User;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Jednokratni token moderatorske forme kreiranja.
 * Izdati i potrošeni tokeni žive u postojećoj database cache tabeli.
 * Zaključavanje koristi postojeću cache_locks tabelu. Nema nove šeme.
 */
final class ModeratorEventCreateFormGuard
{
    public const TTL_SECONDS = 7200;

    public const INVALID_MESSAGE = 'Forma za kreiranje više nije važeća. Otvorite formu ponovo.';

    public const IN_PROGRESS_MESSAGE = 'Čuvanje ovog događaja je već u toku. Sačekajte završetak.';

    public function issue(User $user): string
    {
        $token = (string) Str::uuid();
        $this->cache()->put($this->issuedKey($token), (int) $user->id, self::TTL_SECONDS);

        return $token;
    }

    public function isReplayable(string $token, User $user): bool
    {
        return $this->completed($token, $user) !== null;
    }

    public function assertUsable(string $token, User $user): void
    {
        if ($this->completed($token, $user) !== null) {
            return;
        }

        if ((int) $this->cache()->get($this->issuedKey($token)) !== (int) $user->id) {
            throw new CulturalEventDomainException(self::INVALID_MESSAGE);
        }
    }

    /**
     * @param  callable(): array{entry_id: int, submitted: bool, featured_proposed: bool}  $persist
     * @return array{entry_id: int, submitted: bool, featured_proposed: bool, replayed: bool}
     */
    public function run(string $token, User $user, callable $persist): array
    {
        $this->assertUsable($token, $user);

        $lock = $this->acquire($token);

        try {
            $completed = $this->completed($token, $user);
            if ($completed !== null) {
                return $completed + ['replayed' => true];
            }

            $this->assertUsable($token, $user);

            if (! $this->cache()->add($this->pendingKey($token), (int) $user->id, self::TTL_SECONDS)) {
                $completed = $this->completed($token, $user);
                if ($completed !== null) {
                    return $completed + ['replayed' => true];
                }

                throw new CulturalEventDomainException(self::IN_PROGRESS_MESSAGE);
            }

            try {
                $result = $persist();
                $payload = [
                    'entry_id' => (int) $result['entry_id'],
                    'submitted' => (bool) $result['submitted'],
                    'featured_proposed' => (bool) $result['featured_proposed'],
                    'user_id' => (int) $user->id,
                ];
                $this->cache()->put($this->consumedKey($token), $payload, self::TTL_SECONDS);
                $this->cache()->forget($this->issuedKey($token));
                $this->cache()->forget($this->pendingKey($token));

                return $payload + ['replayed' => false];
            } catch (\Throwable $e) {
                $this->cache()->forget($this->pendingKey($token));
                throw $e;
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{entry_id: int, submitted: bool, featured_proposed: bool}|null
     */
    public function completed(string $token, User $user): ?array
    {
        $payload = $this->cache()->get($this->consumedKey($token));
        if (! is_array($payload) || (int) ($payload['user_id'] ?? 0) !== (int) $user->id) {
            return null;
        }

        return [
            'entry_id' => (int) $payload['entry_id'],
            'submitted' => (bool) ($payload['submitted'] ?? false),
            'featured_proposed' => (bool) ($payload['featured_proposed'] ?? false),
        ];
    }

    private function acquire(string $token): Lock
    {
        $lock = $this->cache()->lock($this->lockKey($token), 30);

        try {
            $lock->block(15);
        } catch (\Throwable) {
            throw new CulturalEventDomainException(self::IN_PROGRESS_MESSAGE);
        }

        return $lock;
    }

    private function cache(): Repository
    {
        return Cache::store('database');
    }

    private function issuedKey(string $token): string
    {
        return 'kk:moderator-create-form:issued:'.$token;
    }

    private function pendingKey(string $token): string
    {
        return 'kk:moderator-create-form:pending:'.$token;
    }

    private function consumedKey(string $token): string
    {
        return 'kk:moderator-create-form:consumed:'.$token;
    }

    private function lockKey(string $token): string
    {
        return 'kk:moderator-create-form:lock:'.$token;
    }
}
