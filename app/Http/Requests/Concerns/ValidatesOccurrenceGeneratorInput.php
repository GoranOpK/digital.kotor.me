<?php

namespace App\Http\Requests\Concerns;

use App\Exceptions\CulturalEventDomainException;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesOccurrenceGeneratorInput
{
    protected function prepareGeneratorInput(): void
    {
        $slots = $this->input('slots');
        if (! is_array($slots) || $slots === []) {
            $slots = [[
                'vrijeme_od' => $this->input('vrijeme_od'),
                'vrijeme_do' => $this->input('vrijeme_do'),
                'cjelodnevno' => $this->boolean('cjelodnevno'),
                'location_id' => $this->input('location_id'),
                'location_manual_name' => $this->input('location_manual_name'),
            ]];
        }

        $normalizedSlots = [];
        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                continue;
            }
            $manual = isset($slot['location_manual_name']) ? trim((string) $slot['location_manual_name']) : '';
            $normalizedSlots[] = [
                'vrijeme_od' => isset($slot['vrijeme_od']) && trim((string) $slot['vrijeme_od']) !== ''
                    ? trim((string) $slot['vrijeme_od'])
                    : null,
                'vrijeme_do' => isset($slot['vrijeme_do']) && trim((string) $slot['vrijeme_do']) !== ''
                    ? trim((string) $slot['vrijeme_do'])
                    : null,
                'cjelodnevno' => filter_var($slot['cjelodnevno'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'location_id' => isset($slot['location_id']) && $slot['location_id'] !== '' && $slot['location_id'] !== null
                    ? (int) $slot['location_id']
                    : null,
                'location_manual_name' => $manual === '' ? null : $manual,
            ];
        }

        $this->merge([
            'slots' => $normalizedSlots,
            'count' => $this->filled('count') ? (int) $this->input('count') : null,
            'end_date' => $this->filled('end_date') ? (string) $this->input('end_date') : null,
            'manifestation_id' => $this->filled('manifestation_id') ? (int) $this->input('manifestation_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function generatorRules(): array
    {
        return [
            'recurrence_type' => ['required', 'string', Rule::in(OccurrenceGenerator::TYPES)],
            'start_date' => ['required', 'date'],
            'count' => ['nullable', 'integer', 'min:1', 'max:'.OccurrenceGenerator::MAX_COUNT],
            'end_date' => ['nullable', 'date'],
            'manifestation_id' => ['nullable', 'integer'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.vrijeme_od' => ['nullable', 'string', 'max:16'],
            'slots.*.vrijeme_do' => ['nullable', 'string', 'max:16'],
            'slots.*.cjelodnevno' => ['sometimes', 'boolean'],
            'slots.*.location_id' => ['nullable', 'integer'],
            'slots.*.location_manual_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validateGeneratorEnding(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $hasCount = $this->input('count') !== null;
            $hasEnd = $this->filled('end_date');
            if ($hasCount === $hasEnd) {
                $validator->errors()->add(
                    'count',
                    'Zadajte tačno jedan završetak: broj Održavanja ili krajnji datum.'
                );

                return;
            }

            if ($hasEnd && $this->input('end_date') < $this->input('start_date')) {
                $validator->errors()->add('end_date', 'Krajnji datum ne može biti prije početnog datuma.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function domainPayload(): array
    {
        return [
            'recurrence_type' => (string) $this->input('recurrence_type'),
            'start_date' => (string) $this->input('start_date'),
            'count' => $this->input('count'),
            'end_date' => $this->input('end_date'),
            'slots' => $this->input('slots', []),
            'manifestation_id' => $this->input('manifestation_id'),
        ];
    }

    protected function generatorDomainError(CulturalEventDomainException $e, Validator $validator): void
    {
        $validator->errors()->add('generator', $e->getMessage());
    }
}
