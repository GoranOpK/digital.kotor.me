<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Http\Requests\Concerns\ValidatesOccurrenceLifecycleFingerprint;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Urednik: Odgodi Održavanje. CR-010 dozvoljava opcioni novi termin u istoj akciji.
 */
class CulturalOccurrencePostponeRequest extends FormRequest
{
    use ValidatesCulturalCatalogItem;
    use ValidatesOccurrenceLifecycleFingerprint;

    public function authorize(): bool
    {
        if (! $this->authorizeKkAdmin()) {
            return false;
        }

        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('kanonski_dogadjaj');
        /** @var CulturalOccurrence|null $occurrence */
        $occurrence = $this->route('odrzavanje');

        return $entry instanceof CulturalEventEntry
            && $occurrence instanceof CulturalOccurrence
            && (int) $occurrence->event_entry_id === (int) $entry->id;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareFingerprint();

        if ($this->has('postponement_reason') && is_string($this->input('postponement_reason'))) {
            $trimmed = trim($this->input('postponement_reason'));
            $this->merge([
                'postponement_reason' => $trimmed === '' ? null : $trimmed,
            ]);
        }

        $this->merge([
            'set_new_termin' => $this->boolean('set_new_termin'),
        ]);

        if (! $this->boolean('set_new_termin')) {
            return;
        }

        $locationId = $this->input('location_id');
        $manualChoice = $locationId === 'manual';
        $merge = [
            'cjelodnevno' => $this->boolean('cjelodnevno'),
            'vrijeme_od' => $this->filled('vrijeme_od') ? trim((string) $this->input('vrijeme_od')) : null,
            'vrijeme_do' => $this->filled('vrijeme_do') ? trim((string) $this->input('vrijeme_do')) : null,
        ];
        if ($this->exists('location_id') || $this->exists('location_manual_name') || $manualChoice) {
            $merge['location_id'] = (! $manualChoice && $this->filled('location_id')) ? (int) $locationId : null;
            $merge['location_manual_name'] = $this->filled('location_manual_name')
                ? trim((string) $this->input('location_manual_name'))
                : null;
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        $newTermin = $this->boolean('set_new_termin');

        return array_merge($this->fingerprintRules(), [
            'postponement_reason' => ['nullable', 'string', 'max:5000'],
            'set_new_termin' => ['sometimes', 'boolean'],
            'status' => ['prohibited'],
            'cancellation_reason' => ['prohibited'],
            'organizer_id' => ['prohibited'],
            'organizer_manual_name' => ['prohibited'],
            'datum' => $newTermin ? ['required', 'date'] : ['prohibited'],
            'vrijeme_od' => $newTermin ? ['nullable', 'string', 'max:16'] : ['prohibited'],
            'vrijeme_do' => $newTermin ? ['nullable', 'string', 'max:16'] : ['prohibited'],
            'cjelodnevno' => $newTermin ? ['boolean'] : ['prohibited'],
            'location_id' => $newTermin ? ['nullable', 'integer'] : ['prohibited'],
            'location_manual_name' => $newTermin ? ['nullable', 'string', 'max:255'] : ['prohibited'],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->wantsNewTermin()) {
                return;
            }

            try {
                $normalized = app(OccurrenceWriter::class)->normalizeAndValidate($this->terminPayload());
                app(\App\Services\CulturalEventDomain\OccurrenceExpiryGuard::class)->assertRescheduleAllowed($normalized);
            } catch (CulturalEventDomainException $e) {
                $validator->errors()->add('occurrence', $e->getMessage());
            }
        });
    }

    public function optionalReason(): ?string
    {
        $reason = $this->validated('postponement_reason');

        return is_string($reason) ? $reason : null;
    }

    public function wantsNewTermin(): bool
    {
        return $this->boolean('set_new_termin');
    }

    /**
     * @return array{
     *     datum: string,
     *     vrijeme_od: ?string,
     *     vrijeme_do: ?string,
     *     cjelodnevno: bool,
     *     location_id: ?int,
     *     location_manual_name: ?string
     * }
     */
    public function terminPayload(): array
    {
        $payload = [
            'datum' => (string) $this->input('datum'),
            'vrijeme_od' => $this->input('vrijeme_od'),
            'vrijeme_do' => $this->input('vrijeme_do'),
            'cjelodnevno' => (bool) $this->input('cjelodnevno'),
        ];

        if ($this->exists('location_id') || $this->exists('location_manual_name')) {
            $payload['location_id'] = $this->input('location_id');
            $payload['location_manual_name'] = $this->input('location_manual_name');
        }

        return $payload;
    }
}
