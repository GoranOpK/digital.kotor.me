<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalMedia;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\TestCase;

class Cr018DraftEditWorkflowHttpTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:00:00', config('app.timezone')));
        Storage::fake('public');
        Storage::fake('local');

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'CR018 kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->organizer = $this->makeOrganizer('CR018 org');
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $this->moderator->id,
            'organizer_id' => $this->organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_editor_and_moderator_draft_forms_use_adopted_section_order(): void
    {
        $editorDraft = $this->makeEditorDraft('CR018 urednik raspored');
        $moderatorDraft = $this->makeModeratorDraft('CR018 moderator raspored');

        $editorHtml = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $editorDraft))
            ->assertOk()
            ->assertSee('Podaci događaja', false)
            ->assertSee('Vrijeme održavanja', false)
            ->assertSee('Isticanje događaja', false)
            ->assertSee('Upravljanje nacrtom', false)
            ->assertDontSee('Završne akcije', false)
            ->assertDontSee('Brisanje događaja', false)
            ->assertSee('Obriši nacrt', false)
            ->assertSee('Sačuvaj izmjene', false)
            ->assertSee('Objavi događaj', false)
            ->assertSee('data-kk-draft-action', false)
            ->assertSee('data-kk-draft-action-value="publish"', false)
            ->assertSee('Za objavu dodajte najmanje jedan termin koji je u toku ili predstoji.', false)
            ->assertDontSee('Pošalji na odobrenje', false)
            ->assertDontSee('ID '.$editorDraft->id, false)
            ->getContent();

        $this->assertSectionOrder($editorHtml);

        $moderatorHtml = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $moderatorDraft))
            ->assertOk()
            ->assertSee('Podaci događaja', false)
            ->assertSee('Vrijeme održavanja', false)
            ->assertSee('Isticanje događaja', false)
            ->assertSee('Upravljanje nacrtom', false)
            ->assertDontSee('Završne akcije', false)
            ->assertDontSee('Obriši nacrt', false)
            ->assertSee('Sačuvaj izmjene', false)
            ->assertSee('Pošalji na odobrenje', false)
            ->assertSee('Za slanje na odobrenje dodajte najmanje jedan termin koji je u toku ili predstoji.', false)
            ->assertDontSee('Objavi događaj', false)
            ->assertDontSee('server-side', false)
            ->assertDontSee('ID '.$moderatorDraft->id, false)
            ->getContent();

        $this->assertSectionOrder($moderatorHtml);
        $this->assertStringNotContainsString('<form method="POST" action="'.route('cultural-moderator-events.update', $moderatorDraft).'"', substr($moderatorHtml, strpos($moderatorHtml, 'kk-occ-add')));

        $this->addOccurrence($editorDraft);
        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $editorDraft->fresh()))
            ->assertOk()
            ->assertDontSee('Za objavu dodajte najmanje jedan termin koji je u toku ili predstoji.', false);

        $this->addOccurrence($moderatorDraft);
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $moderatorDraft->fresh()))
            ->assertOk()
            ->assertDontSee('Za slanje na odobrenje dodajte najmanje jedan termin koji je u toku ili predstoji.', false);
    }

    public function test_moderator_can_save_and_submit_current_edits_in_one_request(): void
    {
        $entry = $this->makeModeratorDraft('Stari naslov');
        $this->addOccurrence($entry);
        $token = $this->moderatorToken($entry);

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-events.update', $entry), [
                'naslov' => 'Novi naslov za slanje',
                'opis' => 'Novi opis',
                'category_id' => $this->category->id,
                'edit_form_token' => $token,
                'moderator_action' => 'submit',
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isPendingApproval());
        $this->assertSame('Novi naslov za slanje', $fresh->naslov);
        $this->assertSame('Novi opis', $fresh->opis);
    }

    public function test_editor_can_save_and_publish_current_edits_in_one_request(): void
    {
        $entry = $this->makeEditorDraft('Stari urednički');
        $this->addOccurrence($entry);
        $token = $this->editorToken($entry);

        $this->actingAs($this->editor)
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Objavljeni novi naslov',
                'opis' => 'Objavljeni novi opis',
                'category_id' => $this->category->id,
                'featured' => '0',
                'edit_form_token' => $token,
                'editor_action' => 'publish',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHas('status', 'Događaj je direktno objavljen.');

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isPublished());
        $this->assertSame('Objavljeni novi naslov', $fresh->naslov);
        $this->assertSame('Objavljeni novi opis', $fresh->opis);

        $this->get(route('cultural-calendar.show', $fresh->id))
            ->assertOk()
            ->assertSee('Objavljeni novi naslov', false)
            ->assertSee('Objavljeni novi opis', false);
    }

    public function test_failed_submit_rolls_back_unsaved_content(): void
    {
        $entry = $this->makeModeratorDraft('Ostaje stari');
        $token = $this->moderatorToken($entry);

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.edit', $entry))
            ->put(route('cultural-moderator-events.update', $entry), [
                'naslov' => 'Ne smije ostati',
                'category_id' => $this->category->id,
                'edit_form_token' => $token,
                'moderator_action' => 'submit',
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry))
            ->assertSessionHasErrors('domain');

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isDraft());
        $this->assertSame('Ostaje stari', $fresh->naslov);
    }

    public function test_failed_publish_cleans_uploaded_cover_and_keeps_previous_content(): void
    {
        $entry = $this->makeEditorDraft('Cover rollback');
        $token = $this->editorToken($entry);
        $mediaBefore = CulturalMedia::query()->count();

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Cover rollback novi',
                'category_id' => $this->category->id,
                'featured' => '0',
                'edit_form_token' => $token,
                'editor_action' => 'publish',
                'cover_file' => $this->uploadJpeg('cr018.jpg'),
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHasErrors('domain')
            ->assertSessionHas('cover_reselect');

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isDraft());
        $this->assertSame('Cover rollback', $fresh->naslov);
        $this->assertNull($fresh->cover_media_id);
        $this->assertSame($mediaBefore, CulturalMedia::query()->count());
    }

    public function test_editor_add_occurrence_keeps_unsaved_title_and_description(): void
    {
        $entry = $this->makeEditorDraft('Sačuvani urednički naslov');
        $entry->opis = 'Sačuvani urednički opis';
        $entry->save();

        $editHtml = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('name="_method" value="PUT"', $editHtml);
        $this->assertStringContainsString('id="kk-draft-edit-form"', $editHtml);
        $this->assertStringContainsString("data.delete('_method')", $editHtml);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.draft-stash', $entry), [
                '_method' => 'PUT',
                'edit_form_token' => 'browser-form-token',
                'editor_action' => 'draft',
                'naslov' => 'Nesačuvani urednički naslov',
                'opis' => 'Nesačuvani urednički opis',
                'category_id' => $this->category->id,
                'cover_file' => $this->uploadJpeg('u1-stash.jpg'),
            ])
            ->assertOk()
            ->assertJson(['stashed' => true]);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.store', $entry), [
                'datum' => now()->addDays(6)->toDateString(),
                'cjelodnevno' => '1',
                'form_target' => 'add',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Nesačuvani urednički naslov', false)
            ->assertSee('Nesačuvani urednički opis', false)
            ->assertSee('Termini održavanja (1)', false)
            ->assertSee('name="cover_stash_keep"', false);

        $fresh = $entry->fresh();
        $this->assertSame('Sačuvani urednički naslov', $fresh->naslov);
        $this->assertSame('Sačuvani urednički opis', $fresh->opis);
        $this->assertNull($fresh->cover_media_id);
        $this->assertSame(1, $fresh->occurrences()->count());
    }

    public function test_helper_actions_keep_unsaved_editor_and_moderator_form_data(): void
    {
        $editorDraft = $this->makeEditorDraft('Sačuvani urednik pomoćne');
        $editorDraft->opis = 'Sačuvani urednički opis pomoćne';
        $editorDraft->save();
        $this->addOccurrence($editorDraft);
        $occurrence = $editorDraft->occurrences()->firstOrFail();

        $this->stashEditor($editorDraft, 'Nesačuvani urednik izmjena', 'Nesačuvani urednički opis izmjena');
        $this->actingAs($this->editor)
            ->put(route('cultural-event-entries.occurrences.update', [$editorDraft, $occurrence]), [
                'datum' => now()->addDays(8)->toDateString(),
                'cjelodnevno' => '1',
                'form_target' => 'edit-'.$occurrence->id,
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $editorDraft));
        $this->assertEditorFormKept($editorDraft, 'Nesačuvani urednik izmjena', 'Nesačuvani urednički opis izmjena');
        $this->assertSame(now()->addDays(8)->toDateString(), $occurrence->fresh()->datum?->toDateString());

        $this->stashEditor($editorDraft, 'Nesačuvani urednik uklanjanje', 'Nesačuvani urednički opis uklanjanje');
        $this->actingAs($this->editor)
            ->delete(route('cultural-event-entries.occurrences.destroy', [$editorDraft, $occurrence]))
            ->assertRedirect(route('cultural-event-entries.edit', $editorDraft));
        $this->assertEditorFormKept($editorDraft, 'Nesačuvani urednik uklanjanje', 'Nesačuvani urednički opis uklanjanje');
        $this->assertSame(0, $editorDraft->occurrences()->count());

        $this->stashEditor($editorDraft, 'Nesačuvani urednik generator', 'Nesačuvani urednički opis generator');
        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.confirm', $editorDraft), [
                'occurrences' => [[
                    'datum' => now()->addDays(9)->toDateString(),
                    'cjelodnevno' => true,
                ]],
            ])
            ->assertOk();
        $this->assertEditorFormKept($editorDraft, 'Nesačuvani urednik generator', 'Nesačuvani urednički opis generator');
        $this->assertSame(1, $editorDraft->occurrences()->count());

        $moderatorDraft = $this->makeModeratorDraft('Sačuvani moderator pomoćne');
        $moderatorDraft->opis = 'Sačuvani moderatorski opis';
        $moderatorDraft->save();

        $this->stashModerator($moderatorDraft, 'Nesačuvani moderator termin', 'Nesačuvani moderatorski opis termin');
        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.occurrences.store', $moderatorDraft), [
                'datum' => now()->addDays(7)->toDateString(),
                'cjelodnevno' => '1',
                'form_target' => 'add',
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $moderatorDraft));
        $this->assertModeratorFormKept($moderatorDraft, 'Nesačuvani moderator termin', 'Nesačuvani moderatorski opis termin');
        $moderatorOccurrence = $moderatorDraft->occurrences()->firstOrFail();

        $this->stashModerator($moderatorDraft, 'Nesačuvani moderator izmjena', 'Nesačuvani moderatorski opis izmjena');
        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-events.occurrences.update', [$moderatorDraft, $moderatorOccurrence]), [
                'datum' => now()->addDays(10)->toDateString(),
                'cjelodnevno' => '1',
                'form_target' => 'edit-'.$moderatorOccurrence->id,
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $moderatorDraft));
        $this->assertModeratorFormKept($moderatorDraft, 'Nesačuvani moderator izmjena', 'Nesačuvani moderatorski opis izmjena');

        $this->stashModerator($moderatorDraft, 'Nesačuvani moderator generator', 'Nesačuvani moderatorski opis generator');
        $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.occurrences.confirm', $moderatorDraft), [
                'occurrences' => [[
                    'datum' => now()->addDays(11)->toDateString(),
                    'cjelodnevno' => true,
                ]],
            ])
            ->assertOk();
        $this->assertModeratorFormKept($moderatorDraft, 'Nesačuvani moderator generator', 'Nesačuvani moderatorski opis generator');

        $this->stashModerator($moderatorDraft, 'Nesačuvani moderator isticanje', 'Nesačuvani moderatorski opis isticanje');
        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal', $moderatorDraft), ['desired' => '1'])
            ->assertRedirect(route('cultural-moderator-events.edit', $moderatorDraft));
        $this->assertModeratorFormKept($moderatorDraft, 'Nesačuvani moderator isticanje', 'Nesačuvani moderatorski opis isticanje');
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $moderatorDraft->fresh()->featured_proposal_status);

        $this->stashEditor($moderatorDraft, 'Nesačuvani urednik odluka', 'Nesačuvani urednički opis odluka');
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $moderatorDraft), ['decision' => 'reject'])
            ->assertRedirect();
        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $moderatorDraft))
            ->assertOk()
            ->assertSee('Nesačuvani urednik odluka', false)
            ->assertSee('Nesačuvani urednički opis odluka', false);
        $this->assertSame('Sačuvani moderator pomoćne', $moderatorDraft->fresh()->naslov);

        $this->stashModerator($moderatorDraft, 'Nesačuvani moderator uklanjanje', 'Nesačuvani moderatorski opis uklanjanje');
        $remaining = $moderatorDraft->occurrences()->firstOrFail();
        $this->actingAs($this->moderator)
            ->delete(route('cultural-moderator-events.occurrences.destroy', [$moderatorDraft, $remaining]))
            ->assertRedirect(route('cultural-moderator-events.edit', $moderatorDraft));
        $this->assertModeratorFormKept($moderatorDraft, 'Nesačuvani moderator uklanjanje', 'Nesačuvani moderatorski opis uklanjanje');
    }

    public function test_helper_stash_preserves_unsaved_main_form_and_cover_choice(): void
    {
        $entry = $this->makeModeratorDraft('Sačuvani naslov');

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.draft-stash', $entry), [
                '_method' => 'PUT',
                'naslov' => 'Nesačuvani naslov',
                'opis' => 'Nesačuvani opis',
                'category_id' => $this->category->id,
                'cover_file' => $this->uploadJpeg('stash.jpg'),
            ])
            ->assertOk()
            ->assertJson(['stashed' => true]);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.occurrences.store', $entry), [
                'datum' => now()->addDays(5)->toDateString(),
                'cjelodnevno' => '1',
                'form_target' => 'add',
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Nesačuvani naslov', false)
            ->assertSee('Nesačuvani opis', false)
            ->assertSee('name="cover_stash_keep"', false);

        $this->assertSame('Sačuvani naslov', $entry->fresh()->naslov);
        $this->assertSame(1, $entry->occurrences()->count());
    }

    public function test_repeated_token_does_not_submit_twice(): void
    {
        $entry = $this->makeModeratorDraft('Dupli token');
        $this->addOccurrence($entry);
        $token = $this->moderatorToken($entry);
        $payload = [
            'naslov' => 'Dupli token',
            'category_id' => $this->category->id,
            'edit_form_token' => $token,
            'moderator_action' => 'submit',
        ];

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-events.update', $entry), $payload)
            ->assertRedirect();

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-events.update', $entry), $payload)
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $this->assertTrue($entry->fresh()->isPendingApproval());
        $this->assertSame(1, CulturalEventEntry::query()->whereKey($entry->id)->count());
    }

    public function test_editor_cannot_publish_or_submit_moderator_draft(): void
    {
        $entry = $this->makeModeratorDraft('Moderatorski nacrt');
        $this->addOccurrence($entry);

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Sačuvaj izmjene', false)
            ->assertDontSee('Objavi događaj', false)
            ->assertDontSee('Pošalji na odobrenje', false)
            ->getContent();

        $this->assertStringNotContainsString('data-kk-draft-action-value="publish"', $html);

        $token = $this->editorToken($entry);
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Pokušaj objave',
                'category_id' => $this->category->id,
                'edit_form_token' => $token,
                'editor_action' => 'publish',
            ])
            ->assertSessionHasErrors('domain');

        $this->assertTrue($entry->fresh()->isDraft());
    }

    public function test_validation_error_preserves_entered_values(): void
    {
        $entry = $this->makeModeratorDraft('Validacija');
        $token = $this->moderatorToken($entry);

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.edit', $entry))
            ->put(route('cultural-moderator-events.update', $entry), [
                'naslov' => str_repeat('A', 300),
                'opis' => 'Ostaje opis',
                'category_id' => $this->category->id,
                'edit_form_token' => $token,
                'moderator_action' => 'draft',
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry))
            ->assertSessionHasErrors('naslov');

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Ostaje opis', false);

        $this->assertSame('Validacija', $entry->fresh()->naslov);
    }

    public function test_featured_limit_rolls_back_and_allows_retry_without_featuring(): void
    {
        $this->occupyThreePublicSlots();
        $entry = $this->makeEditorDraft('Limit objava');
        $this->addOccurrence($entry);
        $token = $this->editorToken($entry);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Limit objava novi',
                'category_id' => $this->category->id,
                'featured' => '1',
                'edit_form_token' => $token,
                'editor_action' => 'publish',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHas('featured_limit', true)
            ->assertSessionHasErrors('domain');

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isDraft());
        $this->assertSame('Limit objava', $fresh->naslov);
        $this->assertFalse((bool) $fresh->featured);

        $this->actingAs($this->editor)
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Limit objava novi',
                'category_id' => $this->category->id,
                'featured' => '0',
                'publish_without_featuring' => '1',
                'edit_form_token' => $token,
                'editor_action' => 'publish',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $published = $entry->fresh();
        $this->assertTrue($published->isPublished());
        $this->assertSame('Limit objava novi', $published->naslov);
        $this->assertFalse((bool) $published->featured);

        $this->get(route('cultural-calendar.show', $published->id))
            ->assertOk()
            ->assertSee('Limit objava novi', false);
    }

    public function test_featured_limit_modal_retries_draft_publish_without_featuring(): void
    {
        $entry = $this->makeEditorDraft('Limit modal nacrt');
        $this->addOccurrence($entry);

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('data-kk-featured-limit-publish', false)
            ->assertSee('data-kk-draft-action', false)
            ->getContent();

        $this->assertStringContainsString('draftAction.value = \'publish\'', $html);
        $this->assertStringContainsString('data-kk-draft-action-value="publish"', $html);
        $this->assertStringContainsString('input[type="checkbox"][name="featured"][form="', $html);
        $this->assertStringContainsString('actionField.value === \'publish\'', $html);
    }

    public function test_draft_save_does_not_publish_or_open_public_detail(): void
    {
        $entry = $this->makeEditorDraft('Samo sacuvan nacrt');
        $this->addOccurrence($entry);
        $token = $this->editorToken($entry);

        $this->actingAs($this->editor)
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Samo sacuvan novi naslov',
                'opis' => 'Samo sacuvan opis',
                'category_id' => $this->category->id,
                'featured' => '0',
                'edit_form_token' => $token,
                'editor_action' => 'draft',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHas('status', 'Događaj je sačuvan.');

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isDraft());
        $this->assertSame('Samo sacuvan novi naslov', $fresh->naslov);
        $this->assertSame('Samo sacuvan opis', $fresh->opis);

        $this->get(route('cultural-calendar.show', $fresh->id))->assertNotFound();
    }

    public function test_create_forms_remain_unchanged(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Pošalji na odobrenje', false)
            ->assertSee('server-side', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Objavi događaj', false);
    }

    private function assertSectionOrder(string $html): void
    {
        $data = strpos($html, 'Podaci događaja');
        $time = strpos($html, 'Vrijeme održavanja');
        $featured = strpos($html, 'Isticanje događaja');
        $final = strpos($html, 'Upravljanje nacrtom');
        $this->assertNotFalse($data);
        $this->assertNotFalse($time);
        $this->assertNotFalse($featured);
        $this->assertNotFalse($final);
        $this->assertTrue($data < $time && $time < $featured && $featured < $final);
    }

    private function stashEditor(CulturalEventEntry $entry, string $title, string $description): void
    {
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.draft-stash', $entry), [
                '_method' => 'PUT',
                'naslov' => $title,
                'opis' => $description,
                'category_id' => $this->category->id,
                'cover_file' => $this->uploadJpeg('editor-helper.jpg'),
            ])
            ->assertOk()
            ->assertJson(['stashed' => true]);
    }

    private function stashModerator(CulturalEventEntry $entry, string $title, string $description): void
    {
        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.draft-stash', $entry), [
                '_method' => 'PUT',
                'naslov' => $title,
                'opis' => $description,
                'category_id' => $this->category->id,
                'cover_file' => $this->uploadJpeg('moderator-helper.jpg'),
            ])
            ->assertOk()
            ->assertJson(['stashed' => true]);
    }

    private function assertEditorFormKept(CulturalEventEntry $entry, string $title, string $description): void
    {
        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee($title, false)
            ->assertSee($description, false)
            ->assertSee('name="cover_stash_keep"', false);

        $fresh = $entry->fresh();
        $this->assertNotSame($title, $fresh->naslov);
        $this->assertNull($fresh->cover_media_id);
    }

    private function assertModeratorFormKept(CulturalEventEntry $entry, string $title, string $description): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee($title, false)
            ->assertSee($description, false)
            ->assertSee('name="cover_stash_keep"', false);

        $fresh = $entry->fresh();
        $this->assertNotSame($title, $fresh->naslov);
        $this->assertNull($fresh->cover_media_id);
    }

    private function editorToken(CulturalEventEntry $entry): string
    {
        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->getContent();
        preg_match('/name="edit_form_token" value="([^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        return $matches[1];
    }

    private function moderatorToken(CulturalEventEntry $entry): string
    {
        $html = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->getContent();
        preg_match('/name="edit_form_token" value="([^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        return $matches[1];
    }

    private function makeEditorDraft(string $title): CulturalEventEntry
    {
        return app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $title,
            'category_id' => $this->category->id,
        ]);
    }

    private function makeModeratorDraft(string $title): CulturalEventEntry
    {
        return app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $title,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
    }

    private function occupyThreePublicSlots(): void
    {
        $lifecycle = app(\App\Services\CulturalEventDomain\EventLifecycle::class);
        for ($i = 1; $i <= 3; $i++) {
            $slot = $this->makeEditorDraft('Slot '.$i);
            $this->addOccurrence($slot);
            app(EventWriter::class)->updateContent($slot, $this->editor, ['featured' => true]);
            $lifecycle->publishDirectly($slot->fresh(), $this->editor);
        }
    }

    private function addOccurrence(CulturalEventEntry $entry): void
    {
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(4)->toDateString(),
            'cjelodnevno' => true,
        ]);
    }

    private function makeOrganizer(string $name): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $name,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $name,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
