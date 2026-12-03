<?php

namespace App\Http\Requests\Concerns;

use App\Identity\Validation\CrpsRegistrationNumberCapture;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use Illuminate\Contracts\Validation\Validator;

trait NormalizesCrpsRegistrationNumber
{
    protected function normalizeCrpsRegistrationNumber(): void
    {
        $this->dropUntrustedCrpsOriginalField();

        if (! $this->exists('crps_number')) {
            CrpsRegistrationNumberCapture::store($this, null);

            return;
        }

        $raw = $this->input('crps_number');
        if (! is_string($raw)) {
            CrpsRegistrationNumberCapture::store($this, null);

            return;
        }

        $result = (new CrpsRegistrationNumberNormalizer)->normalize($raw);
        if ($result->isEmpty()) {
            $this->merge(['crps_number' => '']);
            CrpsRegistrationNumberCapture::store($this, null);

            return;
        }

        if ($result->accepted()) {
            CrpsRegistrationNumberCapture::store($this, $result->original());
            $this->merge(['crps_number' => $result->value()]);

            return;
        }

        CrpsRegistrationNumberCapture::store($this, null);
    }

    public function capturedCrpsRegistrationNumber(): ?string
    {
        return CrpsRegistrationNumberCapture::get($this);
    }

    public function restoreCapturedCrpsRegistrationNumberForRedisplay(): void
    {
        $original = $this->capturedCrpsRegistrationNumber();
        if ($original === null) {
            return;
        }

        $this->merge(['crps_number' => $original]);
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->restoreCapturedCrpsRegistrationNumberForRedisplay();

        parent::failedValidation($validator);
    }

    private function dropUntrustedCrpsOriginalField(): void
    {
        $this->request->remove('crps_number_original');
        $this->query->remove('crps_number_original');
    }
}
