<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use Illuminate\Foundation\Http\FormRequest;

class CulturalEventEntryPublishRequest extends FormRequest
{
    use ValidatesCulturalCatalogItem;

    public function authorize(): bool
    {
        return $this->authorizeKkAdmin();
    }

    public function rules(): array
    {
        return [
            'publish_without_featuring' => ['sometimes', 'boolean'],
            'approve_with_featuring' => ['sometimes', 'boolean'],
            'featured' => ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'publish_without_featuring' => $this->boolean('publish_without_featuring'),
            'approve_with_featuring' => $this->boolean('approve_with_featuring'),
        ]);
    }

    public function wantsPublishWithoutFeaturing(): bool
    {
        return $this->boolean('publish_without_featuring');
    }

    public function wantsApproveWithFeaturing(): ?bool
    {
        if ($this->boolean('approve_with_featuring')) {
            return true;
        }

        if ($this->boolean('publish_without_featuring')) {
            return false;
        }

        return null;
    }
}
