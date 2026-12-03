<?php

namespace App\Identity\Validation;

/**
 * Turns a typed or pasted CRPS registration number into the 8-digit base number.
 * A change number after the slash is ignored and is not appended.
 * Letters and surplus digits are rejected, not stripped.
 */
final class CrpsRegistrationNumberNormalizer
{
    public const MAX_INPUT_LENGTH = 30;

    public const INPUT_HINT = 'Unesite registracioni broj iz CRPS-a. Dozvoljen je unos sa crticom, razmacima i brojem promjene.';

    public const MESSAGE_INVALID_CHARACTERS = 'CRPS registracioni broj sadrži nedozvoljene karaktere.';

    public const MESSAGE_INVALID_STRUCTURE = 'CRPS registracioni broj nije ispravne strukture.';

    public const MESSAGE_EXACT_LENGTH = 'CRPS registracioni broj mora imati tačno 8 cifara.';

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

        if (preg_match('/^([0-9])\s*-\s*([0-9]{7})$/u', $base, $matches) === 1) {
            return CrpsRegistrationNumberNormalization::normalized($matches[1].$matches[2], $trimmed);
        }

        $digitCount = strlen((string) preg_replace('/\D/u', '', $base));
        if ($digitCount !== 8) {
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
