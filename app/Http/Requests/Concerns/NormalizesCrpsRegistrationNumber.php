<?php

namespace App\Http\Requests\Concerns;

use App\Identity\Validation\CrpsRegistrationNumberNormalizer;

trait NormalizesCrpsRegistrationNumber
{
    protected function normalizeCrpsRegistrationNumber(): void
    {
        if (! $this->exists('crps_number')) {
            return;
        }

        $raw = $this->input('crps_number');
        if (! is_string($raw)) {
            return;
        }

        $result = (new CrpsRegistrationNumberNormalizer)->normalize($raw);
        if ($result->isEmpty()) {
            $this->merge(['crps_number' => '']);

            return;
        }

        if ($result->accepted()) {
            $this->merge(['crps_number' => $result->value()]);
        }
    }
}
