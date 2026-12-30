<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\Concerns\HandlesEventCoverUpload;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Models\CulturalEventEntry;
use App\Services\CulturalEventDomain\DraftEventEditFormGuard;
use App\Services\CulturalEventDomain\EventCatalogGuard;
use App\Support\CulturalModeratorEventAccess;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * TS-010.1 — Moderator update Draft; organizer_id se ne mijenja iz requesta.
 */
class CulturalModeratorEventEntryUpdateRequest extends FormRequest
{
    use HandlesEventCoverUpload;
    use ValidatesCulturalCatalogItem;

    public function authorize(): bool
    {
        $user = $this->user();
        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('moderator_dogadjaj');

        if ($user === null || ! $entry instanceof CulturalEventEntry) {
            return false;
        }

        if ($this->isReplay()) {
            return CulturalModeratorEventAccess::isActiveModerator($user);
        }

        return CulturalModeratorEventAccess::canEditDraft($user, $entry);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'naslov' => $this->filled('naslov') ? trim((string) $this->input('naslov')) : null,
            'opis' => $this->filled('opis') ? trim((string) $this->input('opis')) : null,
            'category_id' => $this->filled('category_id') ? (int) $this->input('category_id') : null,
            'tag_ids' => array_values(array_filter(array_map('intval', (array) $this->input('tag_ids', [])))),
            'edit_form_token' => $this->filled('edit_form_token')
                ? trim((string) $this->input('edit_form_token'))
                : null,
        ]);

        if ($this->exists('moderator_action') && ! is_array($this->input('moderator_action'))) {
            $this->merge(['moderator_action' => trim((string) $this->input('moderator_action'))]);
        }

        if ($this->input('naslov') === '') {
            $this->merge(['naslov' => null]);
        }
        if ($this->input('opis') === '') {
            $this->merge(['opis' => null]);
        }
    }

    public function rules(): array
    {
        if ($this->isReplay()) {
            return [
                'edit_form_token' => ['required', 'uuid'],
                'moderator_action' => ['required', 'in:draft,submit'],
            ];
        }

        $rules = [
            'naslov' => ['nullable', 'string', 'max:255'],
            'opis' => ['nullable', 'string', 'max:20000'],
            'organizer_manual_name' => ['prohibited'],
            'category_id' => ['nullable', 'integer'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'featured' => ['prohibited'],
            'cover_stash_keep' => ['sometimes', 'boolean'],
        ] + $this->eventCoverUploadRules();

        if ($this->usesDraftEditWorkflow()) {
            $rules['edit_form_token'] = ['required', 'uuid'];
            $rules['moderator_action'] = ['required', 'in:draft,submit'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'moderator_action.required' => 'Izaberite čuvanje izmjena ili slanje na odobrenje.',
            'moderator_action.in' => 'Akcija forme nije važeća. Izaberite čuvanje izmjena ili slanje na odobrenje.',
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->isReplay()) {
                return;
            }

            /** @var CulturalEventEntry $entry */
            $entry = $this->route('moderator_dogadjaj');
            /** @var EventCatalogGuard $guard */
            $guard = app(EventCatalogGuard::class);

            try {
                if ((int) $this->input('category_id') !== (int) $entry->category_id) {
                    $guard->assertCategoryAllowedForNewLink($this->input('category_id'));
                }

                $currentIds = $entry->tags()->pluck('cultural_tags.id')->map(fn ($id) => (int) $id)->all();
                $newIds = $this->input('tag_ids', []);
                $added = array_values(array_diff($newIds, $currentIds));
                if ($added !== []) {
                    $guard->assertTagsAllowedForNewLinks($added);
                }
            } catch (CulturalEventDomainException $e) {
                $validator->errors()->add('domain', $e->getMessage());
            }
        });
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
        /** @var CulturalEventEntry $entry */
        $entry = $this->route('moderator_dogadjaj');

        return [
            'naslov' => $this->input('naslov'),
            'opis' => $this->input('opis'),
            'organizer_id' => $entry->organizer_id,
            'organizer_manual_name' => null,
            'category_id' => $this->input('category_id'),
            'tag_ids' => $this->input('tag_ids', []),
        ];
    }

    public function usesDraftEditWorkflow(): bool
    {
        return $this->filled('edit_form_token');
    }

    public function wantsSubmit(): bool
    {
        return $this->usesDraftEditWorkflow() && $this->input('moderator_action') === 'submit';
    }

    public function editFormToken(): string
    {
        return (string) $this->input('edit_form_token');
    }

    public function isReplay(): bool
    {
        $user = $this->user();
        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('moderator_dogadjaj');
        $token = (string) $this->input('edit_form_token');
        if ($user === null || ! $entry instanceof CulturalEventEntry || $token === '') {
            return false;
        }

        return app(DraftEventEditFormGuard::class)->isReplayable($token, $user, 'moderator', (int) $entry->id);
    }
}
