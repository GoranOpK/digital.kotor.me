<?php

namespace App\Identity\Validation;

/**
 * Pairs the normalized eight-digit CRPS number with the text the user typed.
 * Display falls back to the normalized number when no original text was stored.
 */
final class CrpsRegistrationNumberRecord
{
    public static function display(?string $normalized, ?string $original): ?string
    {
        if (is_string($original) && $original !== '') {
            return $original;
        }

        if (is_string($normalized) && $normalized !== '') {
            return $normalized;
        }

        return null;
    }

    /**
     * Keep a previously stored original when the submitted text is only the
     * value already shown for an unchanged number. A real edit replaces it.
     * An empty submission leaves the stored pair untouched.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function fromSubmission(
        ?string $storedNormalized,
        ?string $storedOriginal,
        ?string $postedNormalized,
        ?string $capturedOriginal,
    ): array {
        if (! is_string($postedNormalized) || $postedNormalized === '') {
            return [$storedNormalized, self::blankToNull($storedOriginal)];
        }

        $captured = self::blankToNull($capturedOriginal);
        if ($postedNormalized === $storedNormalized && ($captured === null || $captured === self::display($storedNormalized, $storedOriginal))) {
            return [$storedNormalized, self::blankToNull($storedOriginal)];
        }

        return [$postedNormalized, $captured];
    }

    private static function blankToNull(?string $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
