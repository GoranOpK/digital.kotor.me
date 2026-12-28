<?php

namespace App\Rules;

use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AcceptsCrpsRegistrationNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail(CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE);

            return;
        }

        $result = (new CrpsRegistrationNumberNormalizer)->normalize($value);
        if ($result->isEmpty() || $result->accepted()) {
            return;
        }

        $fail($result->message() ?? CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE);
    }
}
