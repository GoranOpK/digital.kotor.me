<?php

namespace App\Http\Requests;

use App\Exceptions\CulturalEventDomainException;
use App\Http\Requests\Concerns\HandlesEventCoverUpload;
use App\Http\Requests\Concerns\ValidatesCulturalCatalogItem;
use App\Models\CulturalEventEntry;
use App\Services\CulturalEventDomain\DraftEventEditFormGuard;
use App\Services\CulturalEventDomain\EventCatalogGuard;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CulturalEventEntryUpdateRequest extends FormRequest
{
    use HandlesEventCoverUpload;
    use ValidatesCulturalCatalogItem;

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
            'featured' => $this->boolean('featured'),
            'edit_form_token' => $this->filled('edit_form_token')
                ? trim((string) $this->input('edit_form_token'))
                : null,
            'publish_without_featuring' => $this->boolean('publish_without_featuring'),
        ]);

        if ($this->exists('editor_action') && ! is_array($this->input('editor_action'))) {
            $this->merge(['editor_action' => trim((string) $this->input('editor_action'))]);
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
        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('kanonski_dogadjaj');
        $hasRegisteredOrganizer = $entry instanceof CulturalEventEntry && $entry->organizer_id !== null;

        if ($this->isReplay()) {
            return [
                'edit_form_token' => ['required', 'uuid'],
                'editor_action' => ['required', 'in:draft,publish'],
            ];
        }

        $rules = [
            'naslov' => ['nullable', 'string', 'max:255'],
            'opis' => ['nullable', 'string', 'max:20000'],
            'organizer_id' => ['prohibited'],
            'organizer_manual_name' => $hasRegisteredOrganizer
                ? ['prohibited']
                : ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'status' => ['prohibited'],
            'featured' => ['sometimes', 'boolean'],
            'cancellation_reason' => ['prohibited'],
            'return_reason' => ['prohibited'],
            'archived_from_status' => ['prohibited'],
            'first_submitted_at' => ['prohibited'],
            'publish_without_featuring' => ['sometimes', 'boolean'],
            'cover_stash_keep' => ['sometimes', 'boolean'],
        ] + $this->eventCoverUploadRules();

        if ($this->usesDraftEditWorkflow()) {
            $rules['edit_form_token'] = ['required', 'uuid'];
            $rules['editor_action'] = ['required', 'in:draft,publish'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'editor_action.required' => 'Izaberite čuvanje izmjena ili objavu događaja.',
            'editor_action.in' => 'Akcija forme nije važeća. Izaberite čuvanje izmjena ili objavu događaja.',
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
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

            /** @var CulturalEventEntry $entry */
            $entry = $this->route('kanonski_dogadjaj');

            if ($this->isReplay()) {
                return;
            }

            if (! $entry->isDraft() && ! $entry->isDirectFlowPublishedContentEditable()) {
                $validator->errors()->add(
                    'domain',
                    'Sadržaj se može mijenjati samo u pripremi ili na Objavljenom događaju bez registrovanog Organizatora.'
                );

                return;
            }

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
     *     organizer_id: ?int,
     *     organizer_manual_name: ?string,
     *     category_id: ?int,
     *     tag_ids: list<int>,
     *     featured?: bool
     * }
     */
    public function domainPayload(): array
    {
        /** @var CulturalEventEntry $entry */
        $entry = $this->route('kanonski_dogadjaj');

        $payload = [
            'naslov' => $this->input('naslov'),
            'opis' => $this->input('opis'),
            'organizer_id' => $entry->organizer_id,
            'organizer_manual_name' => $entry->organizer_id !== null
                ? null
                : $this->input('organizer_manual_name'),
            'category_id' => $this->input('category_id'),
            'tag_ids' => $this->input('tag_ids', []),
        ];

        if ($entry->isDraft() && $this->exists('featured')) {
            $payload['featured'] = $this->wantsPublishWithoutFeaturing()
                ? false
                : $this->boolean('featured');
        }

        return $payload;
    }

    public function usesDraftEditWorkflow(): bool
    {
        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('kanonski_dogadjaj');

        return $entry instanceof CulturalEventEntry
            && $this->filled('edit_form_token');
    }

    public function wantsPublish(): bool
    {
        return $this->usesDraftEditWorkflow() && $this->input('editor_action') === 'publish';
    }

    public function wantsPublishWithoutFeaturing(): bool
    {
        return $this->boolean('publish_without_featuring');
    }

    public function editFormToken(): string
    {
        return (string) $this->input('edit_form_token');
    }

    public function isReplay(): bool
    {
        $user = $this->user();
        /** @var CulturalEventEntry|null $entry */
        $entry = $this->route('kanonski_dogadjaj');
        $token = (string) $this->input('edit_form_token');
        if ($user === null || ! $entry instanceof CulturalEventEntry || $token === '') {
            return false;
        }

        return app(DraftEventEditFormGuard::class)->isReplayable($token, $user, 'editor', (int) $entry->id);
    }
}
