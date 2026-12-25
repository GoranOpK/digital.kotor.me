<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use Illuminate\Foundation\Http\FormRequest;

class CulturalEventEntryRejectRequest extends FormRequest
{
    use ValidatesCulturalCatalogItem;

    public function authorize(): bool
    {
        return $this->authorizeKkAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('rejection_reason') && is_string($this->input('rejection_reason'))) {
            $this->merge([
                'rejection_reason' => trim($this->input('rejection_reason')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:3', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Razlog odbijanja je obavezan.',
            'rejection_reason.min' => 'Razlog odbijanja je obavezan.',
        ];
    }
}
