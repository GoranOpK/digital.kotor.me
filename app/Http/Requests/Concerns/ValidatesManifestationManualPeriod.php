<?php

namespace App\Http\Requests\Concerns;

use App\Exceptions\CulturalEventDomainException;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use Illuminate\Validation\Validator;

trait ValidatesManifestationManualPeriod
{
    /**
     * @param  array<string, mixed>  $merge
     */
    protected function mergeManualPeriod(array &$merge): void
    {
        foreach (['period_start', 'period_end'] as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = $this->filled($key) ? trim((string) $this->input($key)) : null;
            $merge[$key] = $value === '' ? null : $value;
        }
    }

    /**
     * @return array<string, list<string>>
     */
    protected function manualPeriodRules(): array
    {
        return [
            'period_start' => ['nullable', 'date_format:Y-m-d'],
            'period_end' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function assertManualPeriod(Validator $validator): void
    {
        if (! $this->exists('period_start') && ! $this->exists('period_end')) {
            return;
        }

        try {
            app(ManifestationPeriodConsistency::class)->pairFromPayload([
                'period_start' => $this->exists('period_start') ? $this->input('period_start') : null,
                'period_end' => $this->exists('period_end') ? $this->input('period_end') : null,
            ]);
        } catch (CulturalEventDomainException $e) {
            $validator->errors()->add('period_start', $e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function appendManualPeriod(array $payload): array
    {
        foreach (['period_start', 'period_end'] as $key) {
            if ($this->exists($key)) {
                $payload[$key] = $this->input($key);
            }
        }

        return $payload;
    }
}
