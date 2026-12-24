<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KkBug005EditorCalendarDatumTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_selected_date_reaches_the_first_occurrence_field_and_survives_failed_validation(): void
    {
        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create', ['datum' => '2026-12-30']))
            ->assertOk()
            ->assertSee('name="prefill_datum" value="2026-12-30"', false)
            ->assertDontSee('name="occurrences[0][datum]"', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create', ['datum' => '2020-01-01']))
            ->assertOk()
            ->assertDontSee('value="2020-01-01"', false);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create', ['datum' => '2026-12-30']))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Urednički nacrt',
                'organizer_id' => 1,
                'prefill_datum' => '2026-12-30',
            ], $this->editor))
            ->assertSessionHasErrors('organizer_id');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('name="prefill_datum" value="2026-12-30"', false);

        $created = $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Urednički nacrt',
                'prefill_datum' => '2026-12-30',
            ], $this->editor));
        $entry = CulturalEventEntry::query()->where('naslov', 'Urednički nacrt')->firstOrFail();
        $created->assertRedirect(route('cultural-event-entries.edit', [
            'kanonski_dogadjaj' => $entry,
            'datum' => '2026-12-30',
        ]));

        $entry = CulturalEventEntry::query()->where('naslov', 'Urednički nacrt')->firstOrFail();
        $this->assertSame(0, $entry->occurrences()->count());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', ['kanonski_dogadjaj' => $entry, 'datum' => '2026-12-30']))
            ->assertOk()
            ->assertSee('id="new_datum"', false)
            ->assertSee('value="2026-12-30"', false);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', ['kanonski_dogadjaj' => $entry, 'datum' => '2026-12-30']))
            ->post(route('cultural-event-entries.occurrences.store', $entry), [
                'datum' => '2027-01-05',
                'vrijeme_do' => '18:00',
            ])
            ->assertSessionHasErrors('occurrence');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', ['kanonski_dogadjaj' => $entry, 'datum' => '2026-12-30']))
            ->assertOk()
            ->assertSee('value="2027-01-05"', false)
            ->assertDontSee('value="2026-12-30"', false);

        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_manifestation_period_pair_is_prefilled_and_still_follows_cr005(): void
    {
        $form = $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.create', ['datum' => '2026-12-30']))
            ->assertOk()
            ->getContent();
        $this->assertSame(2, substr_count($form, 'value="2026-12-30"'));

        $this->actingAs($this->editor)
            ->from(route('cultural-manifestations.create', ['datum' => '2026-12-30']))
            ->post(route('cultural-manifestations.store'), [
                'naziv' => 'Jedan datum',
                'period_start' => '2026-12-30',
            ])
            ->assertSessionHasErrors('period_start');
        $this->assertSame(0, CulturalManifestation::query()->count());

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.store'), [
                'naziv' => 'Jednodnevna',
                'period_start' => '2026-12-31',
                'period_end' => '2026-12-31',
            ])
            ->assertRedirect();

        $manifestation = CulturalManifestation::query()->where('naziv', 'Jednodnevna')->firstOrFail();
        $this->assertSame('2026-12-31', $manifestation->period_start->toDateString());
        $this->assertSame('2026-12-31', $manifestation->period_end->toDateString());

        $this->actingAs($this->editor)
            ->put(route('cultural-manifestations.update', $manifestation), [
                'naziv' => 'Jednodnevna',
                'period_start' => '',
                'period_end' => '',
            ])
            ->assertRedirect();
        $cleared = $manifestation->fresh();
        $this->assertNull($cleared->period_start);
        $this->assertNull($cleared->period_end);
    }

    public function test_moderator_cannot_open_the_editorial_create_forms(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-event-entries.create', ['datum' => '2026-12-30']))
            ->assertForbidden();
        $this->actingAs($this->moderator)
            ->get(route('cultural-manifestations.create', ['datum' => '2026-12-30']))
            ->assertForbidden();
    }
}
