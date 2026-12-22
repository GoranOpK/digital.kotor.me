<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\Concerns\HandlesEventCoverUpload;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Services\CulturalEventDomain\EventCatalogGuard;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CulturalEventEntryStoreRequest extends FormRequest
{
    use HandlesEventCoverUpload;
    use ValidatesCulturalCatalogItem;

    /** @var list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}> */
    private array $occurrencePayloads = [];

    public function authorize(): bool
    {
        return $this->authorizeKkAdmin();
    }

    protected function prepareForValidation(): void
    {
        $manual = $this->filled('organizer_manual_name')
            ? trim((string) $this->input('organizer_manual_name'))
            : null;

        $this->merge([
            'naslov' => $this->filled('naslov') ? trim((string) $this->input('naslov')) : null,
            'opis' => $this->filled('opis') ? trim((string) $this->input('opis')) : null,
            'organizer_manual_name' => $manual === '' ? null : $manual,
            'category_id' => $this->filled('category_id') ? (int) $this->input('category_id') : null,
            'tag_ids' => array_values(array_filter(array_map('intval', (array) $this->input('tag_ids', [])))),
        ]);

        if ($this->input('naslov') === '') {
            $this->merge(['naslov' => null]);
        }
        if ($this->input('opis') === '') {
            $this->merge(['opis' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'naslov' => ['nullable', 'string', 'max:255'],
            'opis' => ['nullable', 'string', 'max:20000'],
            'organizer_id' => ['prohibited'],
            'organizer_manual_name' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'schedule_confirmed' => ['sometimes', 'boolean'],
            'occurrences' => ['nullable', 'array', 'max:100'],
            'occurrences.*' => ['array'],
            'occurrences.*.datum' => ['nullable', 'date'],
            'occurrences.*.vrijeme_od' => ['nullable', 'string', 'max:16'],
            'occurrences.*.vrijeme_do' => ['nullable', 'string', 'max:16'],
            'occurrences.*.cjelodnevno' => ['sometimes', 'boolean'],
            'occurrences.*.location_id' => ['nullable', 'integer'],
            'occurrences.*.location_manual_name' => ['nullable', 'string', 'max:255'],
        ] + $this->eventCoverUploadRules();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var EventCatalogGuard $guard */
            $guard = app(EventCatalogGuard::class);

            try {
                $guard->assertCategoryAllowedForNewLink($this->input('category_id'));
                $guard->assertTagsAllowedForNewLinks($this->input('tag_ids', []));
            } catch (CulturalEventDomainException $e) {
                $validator->errors()->add('domain', $e->getMessage());
            }

            $occurrenceInput = $this->input('occurrences', []);
            $hasOccurrenceRows = is_array($occurrenceInput) && $occurrenceInput !== [];

            if ($validator->errors()->isNotEmpty() || (! $this->boolean('schedule_confirmed') && ! $hasOccurrenceRows)) {
                return;
            }

            $writer = app(OccurrenceWriter::class);
            foreach (is_array($occurrenceInput) ? $occurrenceInput : [] as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                try {
                    $this->occurrencePayloads[] = $writer->normalizeAndValidate([
                        'datum' => $row['datum'] ?? null,
                        'vrijeme_od' => $row['vrijeme_od'] ?? null,
                        'vrijeme_do' => $row['vrijeme_do'] ?? null,
                        'cjelodnevno' => filter_var($row['cjelodnevno'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'location_id' => ($row['location_id'] ?? null) !== '' ? ($row['location_id'] ?? null) : null,
                        'location_manual_name' => $row['location_manual_name'] ?? null,
                    ]);
                } catch (CulturalEventDomainException $e) {
                    $validator->errors()->add('occurrences.'.$index.'.datum', $e->getMessage());
                }
            }

            if ($validator->errors()->isEmpty() && $this->occurrencePayloads !== []) {
                try {
                    $this->occurrencePayloads = app(OccurrenceGenerator::class)
                        ->normalizePreparedRows($this->occurrencePayloads);
                } catch (CulturalEventDomainException $e) {
                    $validator->errors()->add('domain', $e->getMessage());
                }
            }
        });
    }

    /**
     * @return list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}>
     */
    public function occurrencePayloads(): array
    {
        return $this->occurrencePayloads;
    }

    /**
     * @return array{
     *     naslov: ?string,
     *     opis: ?string,
     *     organizer_id: null,
     *     organizer_manual_name: ?string,
     *     category_id: ?int,
     *     tag_ids: list<int>,
     *     featured: bool
     * }
     */
    public function domainPayload(): array
    {
        return [
            'naslov' => $this->input('naslov'),
            'opis' => $this->input('opis'),
            'organizer_id' => null,
            'organizer_manual_name' => $this->input('organizer_manual_name'),
            'category_id' => $this->input('category_id'),
            'tag_ids' => $this->input('tag_ids', []),
            'featured' => false,
        ];
    }
}
