<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\Concerns\HandlesEventCoverUpload;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Services\CulturalEventDomain\EventCatalogGuard;
use App\Services\CulturalEventDomain\ModeratorEventCreateFormGuard;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalModeratorEventAccess;
use App\Support\CulturalOrganizerContext;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * TS-010.1 — Moderator create Draft; organizer_id se forsira iz konteksta.
 */
class CulturalModeratorEventEntryStoreRequest extends FormRequest
{
    use HandlesEventCoverUpload;
    use ValidatesCulturalCatalogItem;

    /** @var list<array{datum: string, vrijeme_od: ?string, vrijeme_do: ?string, cjelodnevno: bool, location_id: ?int, location_manual_name: ?string}> */
    private array $occurrencePayloads = [];

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! CulturalModeratorEventAccess::isActiveModerator($user)) {
            return false;
        }

        $context = CulturalOrganizerContext::get($user);

        return $context !== null
            && CulturalModeratorEventAccess::canAccessOrganizer($user, $context);
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'naslov' => $this->filled('naslov') ? trim((string) $this->input('naslov')) : null,
            'opis' => $this->filled('opis') ? trim((string) $this->input('opis')) : null,
            'category_id' => $this->filled('category_id') ? (int) $this->input('category_id') : null,
            'tag_ids' => array_values(array_filter(array_map('intval', (array) $this->input('tag_ids', [])))),
            'create_form_token' => $this->filled('create_form_token')
                ? trim((string) $this->input('create_form_token'))
                : null,
        ];

        if ($this->exists('moderator_action') && ! is_array($this->input('moderator_action'))) {
            $merge['moderator_action'] = trim((string) $this->input('moderator_action'));
        }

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
            'moderator_action' => ['required', 'in:draft,submit'],
        ];

        if ($this->isReplay()) {
            return $tokenRules;
        }

        return $tokenRules + [
            'naslov' => ['nullable', 'string', 'max:255'],
            'opis' => ['nullable', 'string', 'max:20000'],
            'organizer_manual_name' => ['prohibited'],
            'category_id' => ['nullable', 'integer'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'skip_occurrences' => ['sometimes', 'boolean'],
            'schedule_confirmed' => ['sometimes', 'boolean'],
            'occurrences' => ['nullable', 'array', 'max:100'],
            'occurrences.*' => ['array'],
            'occurrences.*.datum' => ['nullable', 'date'],
            'occurrences.*.vrijeme_od' => ['nullable', 'string', 'max:16'],
            'occurrences.*.vrijeme_do' => ['nullable', 'string', 'max:16'],
            'occurrences.*.cjelodnevno' => ['sometimes', 'boolean'],
            'occurrences.*.location_id' => ['nullable', 'integer'],
            'occurrences.*.location_manual_name' => ['nullable', 'string', 'max:255'],
            'featured' => ['prohibited'],
            'propose_featured' => ['sometimes', 'boolean'],
        ] + $this->eventCoverUploadRules();
    }

    public function messages(): array
    {
        return [
            'moderator_action.required' => 'Izaberite čuvanje nacrta ili slanje na odobrenje.',
            'moderator_action.in' => 'Akcija forme nije važeća. Izaberite čuvanje nacrta ili slanje na odobrenje.',
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        if ($this->hasFile('cover_file')) {
            session()->flash(
                'cover_reselect',
                'Naslovna fotografija nije sačuvana. Izaberite fotografiju ponovo prije sljedećeg čuvanja ili slanja.'
            );
        }

        $exception = $validator->getException();

        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }

    public function wantsFeaturedProposal(): bool
    {
        return $this->boolean('propose_featured');
    }

    public function wantsSubmit(): bool
    {
        return $this->input('moderator_action') === 'submit';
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

        return app(ModeratorEventCreateFormGuard::class)->isReplayable($token, $user);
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
                $validator->errors()->add('create_form_token', ModeratorEventCreateFormGuard::INVALID_MESSAGE);

                return;
            }

            try {
                app(ModeratorEventCreateFormGuard::class)->assertUsable($token, $user);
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

            if ($this->boolean('skip_occurrences') || $validator->errors()->isNotEmpty()) {
                return;
            }

            $writer = app(OccurrenceWriter::class);
            foreach ($this->input('occurrences', []) as $index => $row) {
                if (! is_array($row) || $this->occurrenceRowIsBlank($row)) {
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

            if ($this->boolean('schedule_confirmed') && $this->occurrencePayloads !== [] && $validator->errors()->isEmpty()) {
                try {
                    $this->occurrencePayloads = app(\App\Services\CulturalEventDomain\OccurrenceGenerator::class)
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
     * @param  array<string, mixed>  $row
     */
    private function occurrenceRowIsBlank(array $row): bool
    {
        $datum = trim((string) ($row['datum'] ?? ''));
        $from = trim((string) ($row['vrijeme_od'] ?? ''));
        $to = trim((string) ($row['vrijeme_do'] ?? ''));
        $manual = trim((string) ($row['location_manual_name'] ?? ''));
        $location = $row['location_id'] ?? null;
        $allDay = filter_var($row['cjelodnevno'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $datum === ''
            && $from === ''
            && $to === ''
            && $manual === ''
            && ($location === null || $location === '')
            && $allDay === false;
    }

    /**
     * @return array{
     *     naslov: ?string,
     *     opis: ?string,
     *     organizer_id: int,
     *     organizer_manual_name: null,
     *     category_id: ?int,
     *     tag_ids: list<int>
     * }
     */
    public function domainPayload(): array
    {
        $organizer = CulturalOrganizerContext::require($this->user());

        return [
            'naslov' => $this->input('naslov'),
            'opis' => $this->input('opis'),
            'organizer_id' => $organizer->id,
            'organizer_manual_name' => null,
            'category_id' => $this->input('category_id'),
            'tag_ids' => $this->input('tag_ids', []),
        ];
    }
}
