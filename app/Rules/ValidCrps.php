<?php

namespace App\Rules;

use App\Identity\Validation\CrpsIdentifierValidator;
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
        $validator = new CrpsIdentifierValidator;
        if ($validator->isValid($value, $this->expectedMark)) {
            return;
        }

        if ($this->expectedMark !== null && $validator->isValid($value)) {
            $fail($this->markMismatchMessage ?? 'CRPS registracioni broj ne odgovara izabranom pravnom obliku.');

            return;
        }

        $fail('CRPS registracioni broj nije ispravan.');
    }
}
