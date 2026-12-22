<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use Illuminate\Foundation\Http\FormRequest;

class CulturalOccurrenceConfirmRequest extends FormRequest
{
    use ValidatesCulturalCatalogItem;

    public function authorize(): bool
    {
        return $this->authorizeKkAdmin();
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
