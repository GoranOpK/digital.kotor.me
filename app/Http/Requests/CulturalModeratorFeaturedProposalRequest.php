<?php

namespace App\Http\Requests;

use App\Models\CulturalEventEntry;
use App\Support\CulturalModeratorEventAccess;
use Illuminate\Foundation\Http\FormRequest;

class CulturalModeratorFeaturedProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('moderator_dogadjaj');

        return $user !== null
            && $entry instanceof CulturalEventEntry
            && CulturalModeratorEventAccess::canEditDraft($user, $entry);
    }

    public function rules(): array
    {
        return [
            'featured' => ['prohibited'],
            'desired' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('desired')) {
            $this->merge([
                'desired' => filter_var($this->input('desired'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            ]);
        }
    }

    public function desiredFeatured(): bool
    {
        return $this->boolean('desired');
    }
}
