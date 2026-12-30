<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr006ModeratorOccurrenceEditUiTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private CulturalOrganizer $organizer;

    private CulturalCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->organizer = $this->makeOrganizer('Org UI');
        $this->grantModerator($this->moderator, $this->organizer);
        $this->category = CulturalCategory::create([
            'naziv' => 'Koncerti',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
    }

    public function test_moderator_edit_page_uses_compact_table_and_centered_dialogs(): void
    {
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        $entry = $this->makeDraft('UI događaj');
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2027-12-22',
            'vrijeme_od' => '18:00',
            'vrijeme_do' => '19:30',
            'cjelodnevno' => false,
            'location_manual_name' => 'Kotor',
        ]);

        $html = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Vrijeme održavanja', false)
            ->assertSee('Termini održavanja (1)', false)
            ->assertDontSee('Nacrt može imati 0 ili više održavanja. Održavanje se može ukloniti dok je događaj nacrt.', false)
            ->assertSee('Pošalji na odobrenje', false)
            ->assertSee('22.12.2027', false)
            ->assertSee('18:00 – 19:30', false)
            ->assertSee('Kotor', false)
            ->assertSee('Dodaj termin', false)
            ->assertSee('Dodaj više termina', false)
            ->assertSee('Raspored održavanja', false)
            ->assertSee('Dnevno', false)
            ->assertSee('Sedmično', false)
            ->assertSee('Mjesečno', false)
            ->assertSee('Ukloniti ovo održavanje?', false)
            ->assertSee('kk-occ-dialog', false)
            ->assertSee('position: fixed', false)
            ->assertSee('max-width: 960px', false)
            ->assertDontSee('N-TR-04', false)
            ->getContent();

        $this->assertStringContainsString('<table class="kk-occ-table">', $html);
        $this->assertStringContainsString('id="kk-occ-add"', $html);
        $this->assertStringContainsString('id="kk-occ-generate"', $html);
        $this->assertSame(1, preg_match('/<dialog id="kk-occ-add"[^>]*>.*?<form method="POST"/s', $html));
        $this->assertDoesNotMatchRegularExpression('/<h3[^>]*>\s*Dodaj termin\s*<\/h3>\s*<form/s', $html);
    }

    public function test_failed_add_reopens_only_the_add_dialog_with_entered_date(): void
    {
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        $entry = $this->makeDraft('UI validacija');
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2027-12-22',
            'cjelodnevno' => true,
        ]);
        $existing = $entry->occurrences()->firstOrFail();

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.edit', $entry))
            ->post(route('cultural-moderator-events.occurrences.store', $entry), [
                'form_target' => 'add',
                'vrijeme_od' => '18:00',
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry))
            ->assertSessionHasErrors('datum');

        $html = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('value="18:00"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="kk-occ-add"[^>]*data-kk-open/', $html);
        $this->assertDoesNotMatchRegularExpression('/<dialog id="kk-occ-edit-'.$existing->id.'"[^>]*data-kk-open/', $html);
        $this->assertDoesNotMatchRegularExpression('/<dialog id="kk-occ-generate"[^>]*data-kk-open/', $html);
        $this->assertStringContainsString('value="2027-12-22"', $html);
    }

    public function test_editor_edit_page_uses_compact_table_and_centered_dialogs(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Urednički nacrt',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2027-12-22',
            'vrijeme_od' => '18:00',
            'vrijeme_do' => '19:30',
            'cjelodnevno' => false,
            'location_manual_name' => 'Kotor',
        ]);

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Vrijeme održavanja', false)
            ->assertSee('Termini održavanja (1)', false)
            ->assertSee('22.12.2027', false)
            ->assertSee('18:00 – 19:30', false)
            ->assertSee('Kotor', false)
            ->assertSee('Dodaj termin', false)
            ->assertSee('Dodaj više termina', false)
            ->assertSee('Druga lokacija', false)
            ->assertSee('Ukloniti ovo održavanje?', false)
            ->assertSee('kk-occ-dialog', false)
            ->assertSee('position: fixed', false)
            ->assertSee('max-width: 960px', false)
            ->assertDontSee('Pošalji na odobrenje', false)
            ->assertDontSee('Objavi događaj', false)
            ->assertDontSee('N-TR-04', false)
            ->assertDontSee('Kataloška lokacija', false)
            ->assertDontSee('+ Dodaj održavanje', false)
            ->getContent();

        $this->assertStringContainsString('<table class="kk-occ-table">', $html);
        $this->assertStringContainsString('id="kk-occ-add"', $html);
        $this->assertStringContainsString('id="kk-occ-generate"', $html);
        $this->assertSame(1, preg_match('/<dialog id="kk-occ-add"[^>]*>.*?<form method="POST"/s', $html));
        $this->assertDoesNotMatchRegularExpression('/<h3[^>]*>\s*Dodaj termin\s*<\/h3>\s*<form/s', $html);
    }

    public function test_editor_failed_add_reopens_only_the_add_dialog_with_entered_date(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Urednička validacija',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2027-12-22',
            'cjelodnevno' => true,
        ]);
        $existing = $entry->occurrences()->firstOrFail();

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.occurrences.store', $entry), [
                'form_target' => 'add',
                'vrijeme_od' => '18:00',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHasErrors('datum');

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('value="18:00"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="kk-occ-add"[^>]*data-kk-open/', $html);
        $this->assertDoesNotMatchRegularExpression('/<dialog id="kk-occ-edit-'.$existing->id.'"[^>]*data-kk-open/', $html);
        $this->assertDoesNotMatchRegularExpression('/<dialog id="kk-occ-generate"[^>]*data-kk-open/', $html);
        $this->assertStringContainsString('value="2027-12-22"', $html);
    }

    private function makeOrganizer(string $naziv): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $naziv,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $naziv,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }

    private function grantModerator(User $user, CulturalOrganizer $organizer): void
    {
        CulturalModeratorAuthorization::query()->updateOrCreate(
            ['user_id' => $user->id, 'organizer_id' => $organizer->id],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );
    }

    private function makeDraft(string $naslov): CulturalEventEntry
    {
        return app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $naslov,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
    }
}
