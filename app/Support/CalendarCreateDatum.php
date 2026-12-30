<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Datum prenesen iz kalendara u kreiranje sadržaja.
 * Važeći je samo današnji ili budući kalendarski dan u vremenskoj zoni aplikacije.
 */
final class CalendarCreateDatum
{
    public static function accepted(mixed $value, ?Carbon $today = null): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $value, (string) config('app.timezone'))->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        if ($parsed->format('Y-m-d') !== $value) {
            return null;
        }

        $today ??= Carbon::now((string) config('app.timezone'))->startOfDay();

        if ($parsed->lt($today)) {
            return null;
        }

        return $value;
    }
}
