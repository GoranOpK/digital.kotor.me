<?php

namespace App\Http\Requests;

use App\Models\CulturalManifestation;
use App\Support\CulturalModeratorManifestationAccess;

/**
 * KK-SEC-002 — moderatorski zahtjev za izmjenu veze. Autorizacija prethodi validaciji.
 */
class CulturalModeratorManifestationEventLinkRequest extends CulturalManifestationEventLinkRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $manifestation = $this->route('moderator_manifestacija');

        return $user !== null
            && $manifestation instanceof CulturalManifestation
            && CulturalModeratorManifestationAccess::canMutateLinks($user, $manifestation);
    }
}
