<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesEventCoverUpload;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Http\Requests\Concerns\ValidatesManifestationManualPeriod;
use App\Models\CulturalManifestation;
use App\Support\CulturalModeratorManifestationAccess;
use Illuminate\Foundation\Http\FormRequest;

class CulturalModeratorManifestationUpdateRequest extends FormRequest
{
    use HandlesEventCoverUpload;
    use ValidatesCulturalCatalogItem;
    use ValidatesManifestationManualPeriod;

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        /** @var CulturalManifestation $manifestation */
        $manifestation = $this->route('moderator_manifestacija');

        return $manifestation instanceof CulturalManifestation
            && CulturalModeratorManifestationAccess::canEditContent($user, $manifestation);
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('naziv')) {
            $merge['naziv'] = $this->filled('naziv') ? trim((string) $this->input('naziv')) : null;
            if ($merge['naziv'] === '') {
                $merge['naziv'] = null;
            }
        }

        if ($this->exists('opis')) {
            $merge['opis'] = $this->filled('opis') ? trim((string) $this->input('opis')) : null;
            if ($merge['opis'] === '') {
                $merge['opis'] = null;
            }
        }

        if ($this->exists('web_stranica')) {
            $merge['web_stranica'] = $this->filled('web_stranica') ? trim((string) $this->input('web_stranica')) : null;
            if ($merge['web_stranica'] === '') {
                $merge['web_stranica'] = null;
            }
        }

        $this->mergeManualPeriod($merge);

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'naziv' => ['sometimes', 'required', 'string', 'max:255'],
            'opis' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'web_stranica' => ['sometimes', 'nullable', 'string', 'max:2048', 'url'],
            'organizer_id' => ['prohibited'],
            'status' => ['prohibited'],
            'event_entry_ids' => ['prohibited'],
            'published_at' => ['prohibited'],
            'cancelled_at' => ['prohibited'],
            'archived_at' => ['prohibited'],
            'first_submitted_at' => ['prohibited'],
        ] + $this->manualPeriodRules() + $this->eventCoverUploadRules();
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->assertManualPeriod($validator);
        });
    }

    /**
     * @return array{
     *     naziv?: ?string,
     *     opis?: ?string,
     *     web_stranica?: ?string
     * }
     */
    public function domainPayload(): array
    {
        $payload = [];

        foreach (['naziv', 'opis', 'web_stranica'] as $key) {
            if ($this->exists($key)) {
                $payload[$key] = $this->input($key);
            }
        }

        return $this->appendManualPeriod($payload);
    }
}
