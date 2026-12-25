<?php

namespace Tests\Support;

use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\Role;
use App\Models\User;
use RuntimeException;

/**
 * Testni akter za EventLifecycle::submitForApproval poslije KK-AUTH-EDITOR-SUBMIT.
 */
final class CulturalEventSubmitActor
{
    public static function forEntry(CulturalEventEntry $entry): User
    {
        $organizerId = (int) $entry->organizer_id;
        if ($organizerId < 1) {
            throw new RuntimeException('Submit actor requires an organizer.');
        }

        $existing = CulturalModeratorAuthorization::query()
            ->where('organizer_id', $organizerId)
            ->where('status', CulturalModeratorAuthorization::STATUS_ACTIVE)
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            return User::query()->findOrFail($existing->user_id);
        }

        $moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);

        CulturalModeratorAuthorization::query()->create([
            'user_id' => $moderator->id,
            'organizer_id' => $organizerId,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);

        return $moderator;
    }
}
