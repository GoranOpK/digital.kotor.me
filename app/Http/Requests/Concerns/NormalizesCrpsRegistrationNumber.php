<?php

namespace App\Http\Requests\Concerns;

use App\Identity\Validation\CrpsRegistrationNumberNormalizer;

trait NormalizesCrpsRegistrationNumber
{
    protected function normalizeCrpsRegistrationNumber(): void
    {
        $this->request->remove('crps_number_original');
        $this->query->remove('crps_number_original');

        if (! $this->exists('crps_number') || ! is_string($this->input('crps_number'))) {
            return;
        }

        $result = (new CrpsRegistrationNumberNormalizer)->normalize($this->input('crps_number'));
        if ($result->isEmpty()) {
            $this->merge(['crps_number' => '']);

            return;
        }

        if ($result->accepted()) {
            $this->merge(['crps_number' => $result->original()]);
        }
    }
}
