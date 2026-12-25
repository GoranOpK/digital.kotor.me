<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalModeratorEventAccess;
use App\Support\CulturalOrganizerContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CulturalModeratorOccurrenceConfirmRequest extends FormRequest
{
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

    public function rules(): array
    {
        return [
            'occurrences' => ['required', 'array', 'min:1', 'max:'.OccurrenceGenerator::MAX_COUNT],
            'occurrences.*.datum' => ['required', 'date'],
            'occurrences.*.vrijeme_od' => ['nullable', 'string', 'max:16'],
            'occurrences.*.vrijeme_do' => ['nullable', 'string', 'max:16'],
            'occurrences.*.cjelodnevno' => ['sometimes', 'boolean'],
            'occurrences.*.location_id' => ['nullable', 'integer'],
            'occurrences.*.location_manual_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                $normalized = [];
                foreach ($this->occurrenceRows() as $row) {
                    $normalized[] = app(OccurrenceWriter::class)->normalizeAndValidate($row);
                }
                app(\App\Services\CulturalEventDomain\OccurrenceExpiryGuard::class)->assertNoneExpired($normalized);
            } catch (CulturalEventDomainException $e) {
                $validator->errors()->add('occurrences', $e->getMessage());
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function occurrenceRows(): array
    {
        $rows = [];
        foreach ((array) $this->input('occurrences', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $rows[] = [
                'datum' => $row['datum'] ?? null,
                'vrijeme_od' => $row['vrijeme_od'] ?? null,
                'vrijeme_do' => $row['vrijeme_do'] ?? null,
                'cjelodnevno' => filter_var($row['cjelodnevno'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'location_id' => ($row['location_id'] ?? null) !== '' ? ($row['location_id'] ?? null) : null,
                'location_manual_name' => $row['location_manual_name'] ?? null,
            ];
        }

        return $rows;
    }
}
