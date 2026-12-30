<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr007CalendarGeneratorStartDateTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00', config('app.timezone')));

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);

        $organizer = $this->makeOrganizer();
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $this->moderator->id,
            'organizer_id' => $organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
        CulturalOrganizerContext::set($this->moderator, $organizer->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_calendar_date_prefills_generator_start_for_moderator_and_editor_create(): void
    {
        $moderatorForm = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create', ['datum' => '2026-12-30']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-kk-gen-start data-kk-expiry-date value="2026-12-30"', $moderatorForm);
        $this->assertStringContainsString('data-kk-prefill-datum="2026-12-30"', $moderatorForm);
        $this->assertDoesNotMatchRegularExpression('/data-kk-gen-start[^>]*readonly/', $moderatorForm);
        $this->assertStringContainsString("startInput.dataset.kkDirty === '1'", $moderatorForm);

        $editorForm = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create', ['datum' => '2026-12-30']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-kk-gen-start data-kk-expiry-date value="2026-12-30"', $editorForm);
        $this->assertStringContainsString('name="prefill_datum" value="2026-12-30"', $editorForm);
        $this->assertDoesNotMatchRegularExpression('/data-kk-gen-start[^>]*readonly/', $editorForm);
        $this->assertStringContainsString("startInput.dataset.kkDirty === '1'", $editorForm);
    }

    public function test_missing_or_past_calendar_date_leaves_generator_start_empty(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('data-kk-gen-start data-kk-expiry-date value=""', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('data-kk-gen-start data-kk-expiry-date value=""', false);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create', ['datum' => '2020-01-01']))
            ->assertOk()
            ->assertSee('data-kk-gen-start data-kk-expiry-date value=""', false)
            ->assertDontSee('value="2020-01-01"', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create', ['datum' => '2020-01-01']))
            ->assertOk()
            ->assertSee('data-kk-gen-start data-kk-expiry-date value=""', false)
            ->assertDontSee('value="2020-01-01"', false);
    }

    public function test_failed_validation_keeps_manually_changed_generator_source_date(): void
    {
        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create', ['datum' => '2026-12-30']))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Moderator nacrt',
                'category_id' => 999999,
                'occurrences' => [
                    ['datum' => '2027-01-05'],
                ],
            ], $this->moderator))
            ->assertSessionHasErrors();

        $moderatorForm = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="occurrences[0][datum]" value="2027-01-05"', $moderatorForm);
        $this->assertStringContainsString('data-kk-gen-start data-kk-expiry-date value="2027-01-05"', $moderatorForm);
        $this->assertStringNotContainsString('data-kk-gen-start data-kk-expiry-date value="2026-12-30"', $moderatorForm);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create', ['datum' => '2026-12-30']))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Urednički nacrt',
                'organizer_id' => 1,
                'prefill_datum' => '2027-01-05',
            ], $this->editor))
            ->assertSessionHasErrors('organizer_id');

        $editorForm = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="prefill_datum" value="2027-01-05"', $editorForm);
        $this->assertStringContainsString('data-kk-gen-start data-kk-expiry-date value="2027-01-05"', $editorForm);
        $this->assertStringNotContainsString('data-kk-gen-start data-kk-expiry-date value="2026-12-30"', $editorForm);
    }

    public function test_editor_edit_after_calendar_create_prefills_generator_until_occurrence_exists(): void
    {
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Urednički kalendar',
                'prefill_datum' => '2026-12-30',
            ], $this->editor))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Urednički kalendar')->firstOrFail();

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', [
                'kanonski_dogadjaj' => $entry,
                'datum' => '2026-12-30',
            ]))
            ->assertOk()
            ->assertSee('id="new_datum"', false)
            ->assertSee('value="2026-12-30"', false)
            ->assertSee('data-kk-gen-start data-kk-expiry-date value="2026-12-30"', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.store', $entry), [
                'datum' => '2026-12-30',
                'cjelodnevno' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', [
                'kanonski_dogadjaj' => $entry,
                'datum' => '2026-12-30',
            ]))
            ->assertOk()
            ->assertSee('data-kk-gen-start data-kk-expiry-date value=""', false);
    }

    private function makeOrganizer(): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->moderator->id,
            'proposed_moderator_is_submitter' => false,
            'proposed_naziv' => 'Org CR007 datum',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => 'Org CR007 datum',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
