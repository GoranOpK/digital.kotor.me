<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\Concerns\HandlesEventCoverUpload;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Services\CulturalEventDomain\EditorEventCreateFormGuard;
use App\Services\CulturalEventDomain\EventCatalogGuard;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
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

        $merge = [
            'naslov' => $this->filled('naslov') ? trim((string) $this->input('naslov')) : null,
            'opis' => $this->filled('opis') ? trim((string) $this->input('opis')) : null,
            'organizer_manual_name' => $manual === '' ? null : $manual,
            'category_id' => $this->filled('category_id') ? (int) $this->input('category_id') : null,
            'tag_ids' => array_values(array_filter(array_map('intval', (array) $this->input('tag_ids', [])))),
            'create_form_token' => $this->filled('create_form_token')
                ? trim((string) $this->input('create_form_token'))
                : null,
        ];

        if ($this->exists('editor_action') && ! is_array($this->input('editor_action'))) {
            $merge['editor_action'] = trim((string) $this->input('editor_action'));
        }

        $merge['featured'] = $this->boolean('featured');
        $merge['publish_without_featuring'] = $this->boolean('publish_without_featuring');

        $this->merge($merge);

        if ($this->input('naslov') === '') {
            $this->merge(['naslov' => null]);
        }
        if ($this->input('opis') === '') {
            $this->merge(['opis' => null]);
        }
    }

    public function rules(): array
    {
        $tokenRules = [
            'create_form_token' => ['required', 'uuid'],
            'editor_action' => ['required', 'in:draft,publish'],
        ];

        if ($this->isReplay()) {
            return $tokenRules;
        }

        return $tokenRules + [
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
            'featured' => ['sometimes', 'boolean'],
            'publish_without_featuring' => ['sometimes', 'boolean'],
        ] + $this->eventCoverUploadRules();
    }

    public function messages(): array
    {
        return [
            'editor_action.required' => 'Izaberite čuvanje nacrta ili objavu događaja.',
            'editor_action.in' => 'Akcija forme nije važeća. Izaberite čuvanje nacrta ili objavu događaja.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->hasFile('cover_file')) {
            session()->flash(
                'cover_reselect',
                'Naslovna fotografija nije sačuvana. Izaberite fotografiju ponovo prije sljedećeg čuvanja ili objave.'
            );
        }

        $exception = $validator->getException();

        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $token = (string) $this->input('create_form_token');
            if ($user === null) {
                $validator->errors()->add('create_form_token', EditorEventCreateFormGuard::INVALID_MESSAGE);

                return;
            }

            try {
                app(EditorEventCreateFormGuard::class)->assertUsable($token, $user);
            } catch (CulturalEventDomainException $e) {
                $validator->errors()->add('create_form_token', $e->getMessage());

                return;
            }

            if ($this->isReplay()) {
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
                    $normalized = $writer->normalizeAndValidate([
                        'datum' => $row['datum'] ?? null,
                        'vrijeme_od' => $row['vrijeme_od'] ?? null,
                        'vrijeme_do' => $row['vrijeme_do'] ?? null,
                        'cjelodnevno' => filter_var($row['cjelodnevno'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'location_id' => ($row['location_id'] ?? null) !== '' ? ($row['location_id'] ?? null) : null,
                        'location_manual_name' => $row['location_manual_name'] ?? null,
                    ]);
                    app(\App\Services\CulturalEventDomain\OccurrenceExpiryGuard::class)->assertNewTerminAllowed($normalized);
                    $this->occurrencePayloads[] = $normalized;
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
    public function wantsPublish(): bool
    {
        return $this->input('editor_action') === 'publish';
    }

    public function createFormToken(): string
    {
        return (string) $this->input('create_form_token');
    }

    public function isReplay(): bool
    {
        $user = $this->user();
        $token = (string) $this->input('create_form_token');
        if ($user === null || $token === '') {
            return false;
        }

        return app(EditorEventCreateFormGuard::class)->isReplayable($token, $user);
    }

    public function domainPayload(): array
    {
        return [
            'naslov' => $this->input('naslov'),
            'opis' => $this->input('opis'),
            'organizer_id' => null,
            'organizer_manual_name' => $this->input('organizer_manual_name'),
            'category_id' => $this->input('category_id'),
            'tag_ids' => $this->input('tag_ids', []),
            'featured' => $this->boolean('publish_without_featuring') ? false : $this->boolean('featured'),
        ];
    }

    public function wantsPublishWithoutFeaturing(): bool
    {
        return $this->boolean('publish_without_featuring');
    }
}
