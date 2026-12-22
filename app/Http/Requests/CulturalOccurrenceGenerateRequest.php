<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Http\Requests\Concerns\ValidatesOccurrenceGeneratorInput;
use App\Models\CulturalEventEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CulturalOccurrenceGenerateRequest extends FormRequest
{
    use ValidatesCulturalCatalogItem;
    use ValidatesOccurrenceGeneratorInput;

    public function authorize(): bool
    {
        if (! $this->authorizeKkAdmin()) {
            return false;
        }

        $entry = $this->route('kanonski_dogadjaj');

        return $entry === null || $entry instanceof CulturalEventEntry;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareGeneratorInput();
    }

    public function rules(): array
    {
        return $this->generatorRules();
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateGeneratorEnding($validator);
    }
}
