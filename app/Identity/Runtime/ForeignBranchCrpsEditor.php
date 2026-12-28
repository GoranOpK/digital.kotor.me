<?php

namespace App\Identity\Runtime;

use App\Identity\CanonicalIdentityReadException;
use App\Identity\CanonicalIdentityReader;
use App\Models\PlatformIdentity;
use App\Models\User;
use App\Security\JmbEncryptedReadException;
use App\Support\UserType;

/**
 * Narrow profile gate for an existing DSPD CRPS correction.
 * Other foreign-branch identifiers stay on their existing locked path.
 */
final class ForeignBranchCrpsEditor
{
    public function editable(User $user, ?string $displayedType): bool
    {
        if (! in_array($displayedType, [UserType::FOREIGN_BRANCH, UserType::LEGACY_FOREIGN_BRANCH], true)) {
            return false;
        }

        return $this->canUpdate($user);
    }

    public function canUpdate(User $user): bool
    {
        if (! app(IdentityMutationGuard::class)->canonicalHttpWriteAllowed()) {
            return false;
        }

        try {
            return app(CanonicalIdentityReader::class)->forUser($user)->subjectType === PlatformIdentity::SUBJECT_FOREIGN_BRANCH;
        } catch (CanonicalIdentityReadException|JmbEncryptedReadException) {
            return false;
        }
    }
}
