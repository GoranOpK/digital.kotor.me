<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\User;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Jednokratni token forme izmjene nacrta.
 * Odvojen od CR-009 i CR-016 tokena kreiranja. Nema nove šeme.
 */
final class DraftEventEditFormGuard
{
    public const TTL_SECONDS = 7200;

    public const INVALID_MESSAGE = 'Forma za izmjenu više nije važeća. Otvorite formu ponovo.';

    public const IN_PROGRESS_MESSAGE = 'Čuvanje ovog događaja je već u toku. Sačekajte završetak.';

    public function issue(User $user, string $scope, int $entryId): string
    {
        $token = (string) Str::uuid();
        $this->cache()->put($this->issuedKey($scope, $token), [
            'user_id' => (int) $user->id,
            'entry_id' => $entryId,
        ], self::TTL_SECONDS);

        return $token;
    }

    public function isReplayable(string $token, User $user, string $scope, int $entryId): bool
    {
        return $this->completed($token, $user, $scope, $entryId) !== null;
    }

    public function assertUsable(string $token, User $user, string $scope, int $entryId): void
    {
        if ($this->completed($token, $user, $scope, $entryId) !== null) {
            return;
        }

        $issued = $this->cache()->get($this->issuedKey($scope, $token));
        if (! is_array($issued)
            || (int) ($issued['user_id'] ?? 0) !== (int) $user->id
            || (int) ($issued['entry_id'] ?? 0) !== $entryId
        ) {
            throw new CulturalEventDomainException(self::INVALID_MESSAGE);
        }
    }

    /**
     * @param  callable(): array{entry_id: int, submitted: bool, published: bool, featured_changed: bool}  $persist
     * @return array{entry_id: int, submitted: bool, published: bool, featured_changed: bool, replayed: bool}
     */
    public function run(string $token, User $user, string $scope, int $entryId, callable $persist): array
    {
        $this->assertUsable($token, $user, $scope, $entryId);

        $lock = $this->acquire($scope, $token);

        try {
            $completed = $this->completed($token, $user, $scope, $entryId);
            if ($completed !== null) {
                return $completed + ['replayed' => true];
            }

            $this->assertUsable($token, $user, $scope, $entryId);

            if (! $this->cache()->add($this->pendingKey($scope, $token), (int) $user->id, self::TTL_SECONDS)) {
                $completed = $this->completed($token, $user, $scope, $entryId);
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
                    'published' => (bool) $result['published'],
                    'featured_changed' => (bool) $result['featured_changed'],
                    'user_id' => (int) $user->id,
                    'scope' => $scope,
                ];
                $this->cache()->put($this->consumedKey($scope, $token), $payload, self::TTL_SECONDS);
                $this->cache()->forget($this->issuedKey($scope, $token));
                $this->cache()->forget($this->pendingKey($scope, $token));

                return $payload + ['replayed' => false];
            } catch (\Throwable $e) {
                $this->cache()->forget($this->pendingKey($scope, $token));
                throw $e;
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{entry_id: int, submitted: bool, published: bool, featured_changed: bool}|null
     */
    public function completed(string $token, User $user, string $scope, int $entryId): ?array
    {
        $payload = $this->cache()->get($this->consumedKey($scope, $token));
        if (! is_array($payload)
            || (int) ($payload['user_id'] ?? 0) !== (int) $user->id
            || (int) ($payload['entry_id'] ?? 0) !== $entryId
            || (string) ($payload['scope'] ?? '') !== $scope
        ) {
            return null;
        }

        return [
            'entry_id' => (int) $payload['entry_id'],
            'submitted' => (bool) ($payload['submitted'] ?? false),
            'published' => (bool) ($payload['published'] ?? false),
            'featured_changed' => (bool) ($payload['featured_changed'] ?? false),
        ];
    }

    private function acquire(string $scope, string $token): Lock
    {
        $lock = $this->cache()->lock($this->lockKey($scope, $token), 30);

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

    private function issuedKey(string $scope, string $token): string
    {
        return 'kk:draft-edit-form:'.$scope.':issued:'.$token;
    }

    private function pendingKey(string $scope, string $token): string
    {
        return 'kk:draft-edit-form:'.$scope.':pending:'.$token;
    }

    private function consumedKey(string $scope, string $token): string
    {
        return 'kk:draft-edit-form:'.$scope.':consumed:'.$token;
    }

    private function lockKey(string $scope, string $token): string
    {
        return 'kk:draft-edit-form:'.$scope.':lock:'.$token;
    }
}
