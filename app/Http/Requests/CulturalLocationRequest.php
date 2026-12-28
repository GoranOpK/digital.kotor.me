<?php

namespace App\Http\Requests;

use App\Models\CulturalLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CulturalLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->role
            && $user->role->name === 'kk_admin';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('naziv') && is_string($this->input('naziv'))) {
            $this->merge([
                'naziv' => trim($this->input('naziv')),
            ]);
        }

        if ($this->has('opis') && is_string($this->input('opis'))) {
            $opis = trim($this->input('opis'));
            $this->merge([
                'opis' => $opis === '' ? null : $opis,
            ]);
        }

        foreach (['latitude', 'longitude'] as $field) {
            if (! $this->exists($field)) {
                continue;
            }

            $value = $this->input($field);
            if (is_string($value)) {
                $value = trim($value);
            }

            $this->merge([
                $field => $value === '' || $value === null ? null : $value,
            ]);
        }

        if ($this->exists('clear_coordinates')) {
            $this->merge([
                'clear_coordinates' => $this->boolean('clear_coordinates'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'naziv' => ['required', 'string', 'max:255'],
            'opis' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(CulturalLocation::STATUSES)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'clear_coordinates' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'naziv.required' => 'Naziv lokacije je obavezan.',
            'status.required' => 'Status lokacije je obavezan.',
            'status.in' => 'Status lokacije nije validan.',
            'latitude.numeric' => 'Geografska širina mora biti broj.',
            'latitude.between' => 'Geografska širina mora biti između -90 i 90.',
            'longitude.numeric' => 'Geografska dužina mora biti broj.',
            'longitude.between' => 'Geografska dužina mora biti između -180 i 180.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateCoordinatePair($validator);

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $status = (string) $this->input('status');
            if ($status !== CulturalLocation::STATUS_ACTIVE) {
                return;
            }

            $naziv = (string) $this->input('naziv');
            $exceptId = $this->route('lokacije')?->getKey();

            if (CulturalLocation::activeDuplicateExists($naziv, $exceptId ? (int) $exceptId : null)) {
                $validator->errors()->add(
                    'naziv',
                    'Već postoji aktivna lokacija sa istim nazivom.'
                );
            }
        });
    }

    /**
     * @return array{naziv: mixed, opis: mixed, status: mixed}
     */
    public function catalogAttributes(): array
    {
        return $this->safe()->only(['naziv', 'opis', 'status']);
    }

    public function wantsCoordinateClear(): bool
    {
        return $this->boolean('clear_coordinates');
    }

    public function hasCompleteCoordinatePair(): bool
    {
        return $this->filled('latitude') && $this->filled('longitude');
    }

    /**
     * Create: omitted/empty pair stores NULL.
     * Update: omitted/empty pair without explicit clear preserves existing coordinates.
     *
     * @return array{latitude: mixed, longitude: mixed}|null
     */
    public function coordinatesForPersist(bool $isUpdate): ?array
    {
        if ($this->wantsCoordinateClear()) {
            return [
                'latitude' => null,
                'longitude' => null,
            ];
        }

        if ($this->hasCompleteCoordinatePair()) {
            return [
                'latitude' => $this->input('latitude'),
                'longitude' => $this->input('longitude'),
            ];
        }

        if ($isUpdate) {
            return null;
        }

        return [
            'latitude' => null,
            'longitude' => null,
        ];
    }

    private function validateCoordinatePair(Validator $validator): void
    {
        $clear = $this->boolean('clear_coordinates');
        $latPresent = $this->exists('latitude') && $this->input('latitude') !== null;
        $lngPresent = $this->exists('longitude') && $this->input('longitude') !== null;

        if ($clear) {
            if ($latPresent || $lngPresent) {
                $validator->errors()->add(
                    'clear_coordinates',
                    'Uklanjanje koordinata zahtijeva prazna polja geografske širine i dužine.'
                );
            }

            return;
        }

        if ($latPresent xor $lngPresent) {
            $validator->errors()->add(
                'latitude',
                'Geografske koordinate moraju biti unesene kao kompletan par ili oba polja prazna.'
            );
        }
    }
}
