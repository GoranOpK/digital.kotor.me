<?php

namespace App\Rules;

use App\Identity\Validation\CrpsIdentifierValidator;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCrps implements ValidationRule
{
    public function __construct(
        private readonly ?int $expectedMark = null,
        private readonly ?string $markMismatchMessage = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail('CRPS registracioni broj nije ispravan.');

            return;
        }

        $base = (new CrpsRegistrationNumberNormalizer)->acceptedBase((string) $value);
        if ($base === null) {
            $fail('CRPS registracioni broj nije ispravan.');

            return;
        }

        $validator = new CrpsIdentifierValidator;
        if ($validator->isValid($base, $this->expectedMark)) {
            return;
        }

        if ($this->expectedMark !== null && $validator->isValid($base)) {
            $fail($this->markMismatchMessage ?? 'CRPS registracioni broj ne odgovara izabranom pravnom obliku.');

            return;
        }

        $fail('CRPS registracioni broj nije ispravan.');
    }
}
