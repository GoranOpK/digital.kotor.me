<?php

namespace App\Http\Requests\Concerns;

trait ValidatesOccurrenceLifecycleFingerprint
{
    /**
     * @return array<string, list<string>>
     */
    protected function fingerprintRules(): array
    {
        return [
            'expected_status' => ['required', 'string', 'max:32'],
            'expected_datum' => ['required', 'date'],
            'expected_vrijeme_od' => ['nullable', 'string', 'max:16'],
            'expected_vrijeme_do' => ['nullable', 'string', 'max:16'],
            'expected_cjelodnevno' => ['nullable'],
            'expected_location_id' => ['nullable', 'integer'],
            'expected_location_manual_name' => ['nullable', 'string', 'max:255'],
            'expected_lifecycle_version' => ['required', 'integer', 'min:0'],
        ];
    }

    protected function prepareFingerprint(): void
    {
        $this->merge([
            'expected_vrijeme_od' => $this->filled('expected_vrijeme_od') ? trim((string) $this->input('expected_vrijeme_od')) : null,
            'expected_vrijeme_do' => $this->filled('expected_vrijeme_do') ? trim((string) $this->input('expected_vrijeme_do')) : null,
            'expected_cjelodnevno' => $this->boolean('expected_cjelodnevno'),
            'expected_location_id' => $this->filled('expected_location_id') ? (int) $this->input('expected_location_id') : null,
            'expected_location_manual_name' => $this->filled('expected_location_manual_name')
                ? trim((string) $this->input('expected_location_manual_name'))
                : null,
            'expected_lifecycle_version' => $this->filled('expected_lifecycle_version')
                ? (int) $this->input('expected_lifecycle_version')
                : null,
        ]);
    }

    /**
     * @return array{
     *     status: string,
     *     datum: string,
     *     vrijeme_od: ?string,
     *     vrijeme_do: ?string,
     *     cjelodnevno: bool,
     *     location_id: ?int,
     *     location_manual_name: ?string,
     *     lifecycle_version: int
     * }
     */
    public function expectedState(): array
    {
        return [
            'status' => (string) $this->input('expected_status'),
            'datum' => (string) $this->input('expected_datum'),
            'vrijeme_od' => $this->input('expected_vrijeme_od'),
            'vrijeme_do' => $this->input('expected_vrijeme_do'),
            'cjelodnevno' => $this->boolean('expected_cjelodnevno'),
            'location_id' => $this->filled('expected_location_id') ? (int) $this->input('expected_location_id') : null,
            'location_manual_name' => $this->input('expected_location_manual_name'),
            'lifecycle_version' => (int) $this->input('expected_lifecycle_version'),
        ];
    }
}
