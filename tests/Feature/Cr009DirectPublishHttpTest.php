<?php

namespace Tests\Feature;

use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalMedia;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\CulturalEventDomain\EditorEventCreateFormGuard;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\TestCase;

class Cr009DirectPublishHttpTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regularUser;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Storage::fake('public');

        $korisnikId = Role::where('name', 'korisnik')->firstOrFail()->id;
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'CR009 kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR009 org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR009 org',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
        CulturalModeratorAuthorization::query()->updateOrCreate(
            [
                'user_id' => $this->moderator->id,
                'organizer_id' => $this->organizer->id,
            ],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );
    }

    public function test_editor_create_form_shows_three_actions_and_hides_old_save_label(): void
    {
        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Otkaži', false)
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Objavi događaj', false)
            ->assertDontSee('Sačuvaj i nastavi', false)
            ->assertSee('name="create_form_token"', false)
            ->assertSee('data-kk-editor-action', false)
            ->assertSee('event.submitter', false)
            ->assertSee('removeAttribute(\'name\')', false)
            ->assertSee('kk-occ-btn kk-occ-btn-primary', false)
            ->assertSee('Istakni događaj', false)
            ->getContent();

        $cancel = strpos($html, '>Otkaži</a>');
        $draft = strpos($html, 'Sačuvaj nacrt');
        $publish = strpos($html, 'Objavi događaj');
        $this->assertNotFalse($cancel);
        $this->assertNotFalse($draft);
        $this->assertNotFalse($publish);
        $this->assertLessThan($draft, $cancel);
        $this->assertLessThan($publish, $draft);
    }

    public function test_save_draft_keeps_loose_validation_and_opens_edit(): void
    {
        $response = $this->actingAs($this->editor)->post(
            route('cultural-event-entries.store'),
            $this->editorEventCreatePayload([
                'naslov' => null,
            ], $this->editor)
        );

        $entry = CulturalEventEntry::query()->firstOrFail();
        $response->assertRedirect(route('cultural-event-entries.edit', $entry));
        $this->assertTrue($entry->isDraft());
        $this->assertSame(0, $entry->occurrences()->count());
        $this->get(route('cultural-calendar.show', $entry->id))->assertNotFound();
    }

    public function test_publish_from_create_opens_published_event_and_emits_history_after_commit(): void
    {
        $response = $this->actingAs($this->editor)->post(
            route('cultural-event-entries.store'),
            $this->editorEventCreatePayload($this->publishablePayload('Direktna objava'), $this->editor)
        );

        $entry = CulturalEventEntry::query()->where('naslov', 'Direktna objava')->firstOrFail();
        $response->assertRedirect(route('cultural-event-entries.edit', $entry));
        $response->assertSessionHas('status', 'Događaj je direktno objavljen.');
        $this->assertTrue($entry->isPublished());
        $this->assertNotNull($entry->first_published_at);
        $this->assertSame(1, $entry->occurrences()->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_01, $entry->id))->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_06, $entry->id))->count());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Status: Objavljen', false);

        $this->get(route('cultural-calendar.show', $entry->id))->assertOk();
    }

    public function test_failed_publish_leaves_no_event_occurrence_or_cover_and_keeps_input(): void
    {
        $mediaBefore = CulturalMedia::query()->count();

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Bez termina',
                'category_id' => $this->category->id,
                'cover_file' => $this->uploadJpeg('cr009.jpg'),
                'editor_action' => 'publish',
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'))
            ->assertSessionHasErrors('domain')
            ->assertSessionHas('cover_reselect');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
        $this->assertSame($mediaBefore, CulturalMedia::query()->count());
        $this->assertSame(0, CulturalActivityRecord::query()->count());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Bez termina', false)
            ->assertSee('Naslovna fotografija nije sačuvana.', false);
    }

    public function test_publish_without_title_or_inactive_category_creates_nothing(): void
    {
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'category_id' => $this->category->id,
                'editor_action' => 'publish',
                'occurrences' => [$this->occurrenceRow()],
            ], $this->editor))
            ->assertSessionHasErrors('domain');

        $inactive = CulturalCategory::create([
            'naziv' => 'Neaktivna CR009',
            'status' => CulturalCategory::STATUS_INACTIVE,
        ]);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Neaktivna',
                'category_id' => $inactive->id,
                'editor_action' => 'publish',
                'occurrences' => [$this->occurrenceRow()],
            ], $this->editor))
            ->assertSessionHasErrors('domain');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalActivityRecord::query()->count());
    }

    public function test_repeated_same_form_token_does_not_create_second_event(): void
    {
        $payload = $this->editorEventCreatePayload($this->publishablePayload('Isti token'), $this->editor);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->firstOrFail();

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->assertSame(1, CulturalEventEntry::query()->count());
        $this->assertSame(1, CulturalOccurrence::query()->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_01, $entry->id))->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_06, $entry->id))->count());
    }

    public function test_two_forms_with_identical_content_create_two_events(): void
    {
        $content = $this->publishablePayload('Isti sadržaj');

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload($content, $this->editor))
            ->assertRedirect();
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload($content, $this->editor))
            ->assertRedirect();

        $this->assertSame(2, CulturalEventEntry::query()->where('naslov', 'Isti sadržaj')->count());
    }

    public function test_moderator_and_regular_user_cannot_use_editor_create_publish(): void
    {
        $payload = $this->editorEventCreatePayload($this->publishablePayload('Zabranjeno'), $this->editor);

        $this->actingAs($this->moderator)
            ->withSession([CulturalOrganizerContext::SESSION_KEY => $this->organizer->id])
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertForbidden();

        $this->assertSame(0, CulturalEventEntry::query()->count());
    }

    public function test_moderator_create_form_is_unchanged(): void
    {
        $this->actingAs($this->moderator)
            ->withSession([CulturalOrganizerContext::SESSION_KEY => $this->organizer->id])
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Pošalji na odobrenje', false)
            ->assertDontSee('Objavi događaj', false)
            ->assertDontSee('Sačuvaj i nastavi', false);
    }

    public function test_saved_draft_can_still_be_published_from_edit(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Kasnija objava',
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(4)->toDateString(),
            'cjelodnevno' => true,
        ]);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.publish', $entry))
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->assertTrue($entry->fresh()->isPublished());
    }

    public function test_missing_form_token_is_rejected(): void
    {
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), [
                'naslov' => 'Bez tokena',
                'editor_action' => 'draft',
            ])
            ->assertSessionHasErrors('create_form_token');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertNotSame('', EditorEventCreateFormGuard::INVALID_MESSAGE);
    }

    public function test_missing_editor_action_is_rejected_without_saving(): void
    {
        $payload = $this->editorEventCreatePayload([
            'naslov' => 'Bez akcije',
            'category_id' => $this->category->id,
            'occurrences' => [$this->occurrenceRow()],
        ], $this->editor);
        unset($payload['editor_action']);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertRedirect(route('cultural-event-entries.create'))
            ->assertSessionHasErrors('editor_action');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_invalid_editor_action_is_rejected_without_saving(): void
    {
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Pogrešna akcija',
                'category_id' => $this->category->id,
                'editor_action' => 'save',
                'occurrences' => [$this->occurrenceRow()],
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'))
            ->assertSessionHasErrors('editor_action');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_duplicate_editor_action_values_are_rejected_without_saving(): void
    {
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Dvije akcije',
                'category_id' => $this->category->id,
                'editor_action' => ['draft', 'publish'],
                'occurrences' => [$this->occurrenceRow()],
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'))
            ->assertSessionHasErrors('editor_action');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_failed_missing_action_keeps_entered_data_and_prepared_terms(): void
    {
        $payload = $this->editorEventCreatePayload([
            'naslov' => 'Zadržani unos',
            'opis' => 'Opis ostaje',
            'category_id' => $this->category->id,
            'occurrences' => [$this->occurrenceRow()],
            'cover_file' => $this->uploadJpeg('cr009-action.jpg'),
        ], $this->editor);
        unset($payload['editor_action']);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertRedirect(route('cultural-event-entries.create'))
            ->assertSessionHasErrors('editor_action')
            ->assertSessionHas('cover_reselect');

        $this->assertSame(0, CulturalEventEntry::query()->count());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Zadržani unos', false)
            ->assertSee('Opis ostaje', false)
            ->assertSee($this->occurrenceRow()['datum'], false)
            ->assertSee('Naslovna fotografija nije sačuvana.', false)
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Objavi događaj', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function publishablePayload(string $title): array
    {
        return [
            'naslov' => $title,
            'category_id' => $this->category->id,
            'editor_action' => 'publish',
            'occurrences' => [$this->occurrenceRow()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function occurrenceRow(): array
    {
        return [
            'datum' => now()->addDays(6)->toDateString(),
            'cjelodnevno' => '1',
        ];
    }
}
