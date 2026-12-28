<?php

namespace App\Identity\Validation;

/**
 * Derives the eight- or nine-digit CRPS base used only for in-memory validation.
 * The stored registration number remains the trimmed text that was entered,
 * including the dash, internal spaces, slash and change number.
 * A change number is not appended to the base.
 * Letters and surplus digits are rejected, not stripped.
 */
final class CrpsRegistrationNumberNormalizer
{
    public const MAX_INPUT_LENGTH = 30;

    public const INPUT_HINT = 'Unesite registracioni broj iz CRPS-a. Dozvoljen je unos sa crticom, razmacima i brojem promjene.';

    public const MESSAGE_INVALID_CHARACTERS = 'CRPS registracioni broj sadrži nedozvoljene karaktere.';

    public const MESSAGE_INVALID_STRUCTURE = 'CRPS registracioni broj nije ispravne strukture.';

    public const MESSAGE_EXACT_LENGTH = 'CRPS registracioni broj mora sadržati odgovarajuću identifikacionu oznaku i sedmocifreni redni broj.';

    public const MESSAGE_TOO_LONG = 'CRPS registracioni broj može imati najviše 30 karaktera.';

    public function normalize(string $input): CrpsRegistrationNumberNormalization
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return CrpsRegistrationNumberNormalization::empty();
        }

        if (mb_strlen($trimmed) > self::MAX_INPUT_LENGTH) {
            return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_TOO_LONG);
        }

        if (preg_match('/[^0-9\s\-\/]/u', $trimmed) === 1) {
            return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_INVALID_CHARACTERS);
        }

        if (substr_count($trimmed, '/') > 1) {
            return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_INVALID_STRUCTURE);
        }

        $base = $trimmed;
        if (str_contains($trimmed, '/')) {
            [$basePart, $changePart] = explode('/', $trimmed, 2);
            $change = trim($changePart);
            if ($change === '' || preg_match('/^[0-9]+$/u', $change) !== 1) {
                return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_INVALID_STRUCTURE);
            }

            $base = trim($basePart);
        }

        if (preg_match('/^[0-9]{8}$/u', $base) === 1) {
            return CrpsRegistrationNumberNormalization::normalized($base, $trimmed);
        }

        if (preg_match('/^[0-9]{9}$/u', $base) === 1) {
            $mark = (int) substr($base, 0, 2);
            if ($mark >= CrpsIdentifierValidator::MARK_OTHER_BUSINESS && $mark <= CrpsIdentifierValidator::MARK_EEIG) {
                return CrpsRegistrationNumberNormalization::normalized($base, $trimmed);
            }

            return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_EXACT_LENGTH);
        }

        if (preg_match('/^([0-9])\s*-\s*([0-9]{7})$/u', $base, $matches) === 1) {
            if ($matches[1] === '0') {
                return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_INVALID_STRUCTURE);
            }

            return CrpsRegistrationNumberNormalization::normalized($matches[1].$matches[2], $trimmed);
        }

        if (preg_match('/^([0-9]{2})\s*-\s*([0-9]{7})$/u', $base, $matches) === 1) {
            $mark = (int) $matches[1];
            if ($mark >= CrpsIdentifierValidator::MARK_OTHER_BUSINESS && $mark <= CrpsIdentifierValidator::MARK_EEIG) {
                return CrpsRegistrationNumberNormalization::normalized($matches[1].$matches[2], $trimmed);
            }

            return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_INVALID_STRUCTURE);
        }

        $digitCount = strlen((string) preg_replace('/\D/u', '', $base));
        if ($digitCount !== 8 && $digitCount !== 9) {
            return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_EXACT_LENGTH);
        }

        return CrpsRegistrationNumberNormalization::rejected(self::MESSAGE_INVALID_STRUCTURE);
    }

    public function acceptedBase(string $input): ?string
    {
        $result = $this->normalize($input);

        return $result->accepted() ? $result->value() : null;
    }
}
