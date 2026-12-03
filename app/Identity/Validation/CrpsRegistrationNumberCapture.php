<?php

namespace App\Identity\Validation;

use Illuminate\Http\Request;

/**
 * Server-side copy of the CRPS text taken from crps_number before normalization.
 * A client-supplied crps_number_original field is never read.
 */
final class CrpsRegistrationNumberCapture
{
    public const ATTRIBUTE = 'captured_crps_registration_number';

    public static function store(Request $request, ?string $original): void
    {
        if (! is_string($original) || $original === '') {
            $request->attributes->remove(self::ATTRIBUTE);

            return;
        }

        $request->attributes->set(self::ATTRIBUTE, $original);
    }

    public static function get(Request $request): ?string
    {
        $value = $request->attributes->get(self::ATTRIBUTE);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
