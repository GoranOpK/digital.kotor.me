<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesOccurrenceGeneratorInput;
use App\Models\CulturalEventEntry;
use App\Support\CulturalModeratorEventAccess;
use App\Support\CulturalOrganizerContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CulturalModeratorOccurrenceGenerateRequest extends FormRequest
{
    use ValidatesOccurrenceGeneratorInput;

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! CulturalModeratorEventAccess::isActiveModerator($user)) {
            return false;
        }

        $entry = $this->route('moderator_dogadjaj');
        if ($entry instanceof CulturalEventEntry) {
            return CulturalModeratorEventAccess::canEditDraft($user, $entry);
        }

        $context = CulturalOrganizerContext::get($user);

        return $context !== null
            && CulturalModeratorEventAccess::canAccessOrganizer($user, $context);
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
