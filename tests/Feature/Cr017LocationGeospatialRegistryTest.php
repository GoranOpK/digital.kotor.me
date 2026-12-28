<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalLocation;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * CR-017 — geografski registar lokacija.
 */
class Cr017LocationGeospatialRegistryTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->assertSame(
            'opstinakotor_digital_testing',
            DB::connection()->getDatabaseName(),
            'CR-017 tests must run only against the isolated local testing database.'
        );

        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_editor_can_create_location_without_coordinates(): void
    {
        $response = $this->actingAs($this->editor)->post(route('cultural-locations.store'), [
            'naziv' => 'Trg od Oružja',
            'opis' => 'Centar',
            'status' => CulturalLocation::STATUS_ACTIVE,
        ]);

        $response->assertRedirect(route('cultural-locations.index'));
        $location = CulturalLocation::query()->first();
        $this->assertNotNull($location);
        $this->assertNull($location->latitude);
        $this->assertNull($location->longitude);
        $this->assertFalse($location->hasCoordinates());
    }

    public function test_editor_can_create_location_with_complete_coordinate_pair(): void
    {
        $response = $this->actingAs($this->editor)->post(route('cultural-locations.store'), [
            'naziv' => 'Katedrala',
            'status' => CulturalLocation::STATUS_ACTIVE,
            'latitude' => '42.4247000',
            'longitude' => '18.7712000',
            'clear_coordinates' => '0',
        ]);

        $response->assertRedirect(route('cultural-locations.index'));
        $location = CulturalLocation::query()->first();
        $this->assertTrue($location->hasCoordinates());
        $this->assertEqualsWithDelta(42.4247, (float) $location->latitude, 0.0000001);
        $this->assertEqualsWithDelta(18.7712, (float) $location->longitude, 0.0000001);
    }

    public function test_incomplete_coordinate_pair_is_rejected(): void
    {
        $response = $this->actingAs($this->editor)->from(route('cultural-locations.create'))->post(route('cultural-locations.store'), [
            'naziv' => 'Nepotpun par',
            'status' => CulturalLocation::STATUS_ACTIVE,
            'latitude' => '42.4247000',
            'longitude' => '',
        ]);

        $response->assertRedirect(route('cultural-locations.create'));
        $response->assertSessionHasErrors('latitude');
        $this->assertSame(0, CulturalLocation::count());
    }

    public function test_out_of_range_coordinates_are_rejected(): void
    {
        $response = $this->actingAs($this->editor)->from(route('cultural-locations.create'))->post(route('cultural-locations.store'), [
            'naziv' => 'Van opsega',
            'status' => CulturalLocation::STATUS_ACTIVE,
            'latitude' => '91',
            'longitude' => '18.77',
        ]);

        $response->assertRedirect(route('cultural-locations.create'));
        $response->assertSessionHasErrors('latitude');
        $this->assertSame(0, CulturalLocation::count());
    }

    public function test_omitted_coordinates_on_update_preserve_existing_pair(): void
    {
        $location = $this->makeLocatedPlace();

        $response = $this->actingAs($this->editor)->put(route('cultural-locations.update', $location), [
            'naziv' => 'Katedrala ažurirana',
            'opis' => 'Novi opis',
            'status' => CulturalLocation::STATUS_ACTIVE,
        ]);

        $response->assertRedirect(route('cultural-locations.index'));
        $location->refresh();
        $this->assertSame('Katedrala ažurirana', $location->naziv);
        $this->assertEqualsWithDelta(42.4247, (float) $location->latitude, 0.0000001);
        $this->assertEqualsWithDelta(18.7712, (float) $location->longitude, 0.0000001);
    }

    public function test_empty_coordinates_without_explicit_clear_preserve_existing_pair(): void
    {
        $location = $this->makeLocatedPlace();

        $response = $this->actingAs($this->editor)->put(route('cultural-locations.update', $location), [
            'naziv' => 'Katedrala',
            'status' => CulturalLocation::STATUS_ACTIVE,
            'latitude' => '',
            'longitude' => '',
            'clear_coordinates' => '0',
        ]);

        $response->assertRedirect(route('cultural-locations.index'));
        $location->refresh();
        $this->assertTrue($location->hasCoordinates());
        $this->assertEqualsWithDelta(42.4247, (float) $location->latitude, 0.0000001);
        $this->assertEqualsWithDelta(18.7712, (float) $location->longitude, 0.0000001);
    }

    public function test_explicit_clear_removes_coordinates(): void
    {
        $location = $this->makeLocatedPlace();

        $response = $this->actingAs($this->editor)->put(route('cultural-locations.update', $location), [
            'naziv' => 'Katedrala',
            'status' => CulturalLocation::STATUS_ACTIVE,
            'latitude' => '',
            'longitude' => '',
            'clear_coordinates' => '1',
        ]);

        $response->assertRedirect(route('cultural-locations.index'));
        $location->refresh();
        $this->assertNull($location->latitude);
        $this->assertNull($location->longitude);
        $this->assertFalse($location->hasCoordinates());
    }

    public function test_editor_create_and_edit_forms_include_map_and_configurable_tiles(): void
    {
        config([
            'cultural_map.tile_url' => 'https://tiles.example.test/{z}/{x}/{y}.png',
            'cultural_map.attribution' => 'Test attribution',
        ]);

        $create = $this->actingAs($this->editor)->get(route('cultural-locations.create'));
        $create->assertOk();
        $create->assertSee('data-kk-location-map="1"', false);
        $create->assertSee('https://tiles.example.test/{z}/{x}/{y}.png', false);
        $create->assertSee('Test attribution', false);
        $create->assertSee('Ukloni koordinate', false);
        $create->assertSee('42.4247', false);
        $create->assertSee('18.7712', false);

        $location = $this->makeLocatedPlace();
        $edit = $this->actingAs($this->editor)->get(route('cultural-locations.edit', $location));
        $edit->assertOk();
        $edit->assertSee('data-kk-location-map="1"', false);
        $edit->assertSee('data-latitude="42.4247000"', false);
        $edit->assertSee('data-longitude="18.7712000"', false);
        $edit->assertSee('Ukloni koordinate', false);

        $index = $this->actingAs($this->editor)->get(route('cultural-locations.index'));
        $index->assertOk();
        $index->assertDontSee('data-kk-location-map="1"', false);
        $index->assertDontSee('leaflet', false);
    }

    public function test_moderator_regular_user_and_guest_cannot_manage_coordinates(): void
    {
        $location = $this->makeLocatedPlace();

        $this->actingAs($this->moderator)
            ->get(route('cultural-locations.edit', $location))
            ->assertForbidden();
        $this->actingAs($this->moderator)
            ->put(route('cultural-locations.update', $location), [
                'naziv' => 'Nedozvoljeno',
                'status' => CulturalLocation::STATUS_ACTIVE,
                'latitude' => '42.1',
                'longitude' => '18.1',
            ])
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->post(route('cultural-locations.store'), [
                'naziv' => 'Nedozvoljeno',
                'status' => CulturalLocation::STATUS_ACTIVE,
                'latitude' => '42.1',
                'longitude' => '18.1',
            ])
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->get(route('cultural-locations.create'))->assertRedirect();
        $this->put(route('cultural-locations.update', $location), [
            'naziv' => 'Gost',
            'status' => CulturalLocation::STATUS_ACTIVE,
            'clear_coordinates' => '1',
        ])->assertRedirect();

        $location->refresh();
        $this->assertTrue($location->hasCoordinates());
    }

    public function test_guest_sees_directions_link_for_occurrence_catalog_location_with_coordinates(): void
    {
        $location = $this->makeLocatedPlace();
        $entry = $this->makePublishedEntry('Javni događaj sa koordinatama');
        $this->makeOccurrence($entry, [
            'datum' => '2026-12-30',
            'location_id' => $location->id,
        ]);

        $response = $this->get(route('cultural-calendar.show', $entry->id));
        $response->assertOk();
        $response->assertSee('Katedrala', false);
        $response->assertSee('Uputstva za dolazak', false);
        $response->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=', false);
        $response->assertSee(rawurlencode('42.4247000,18.7712000'), false);
        $response->assertDontSee('leaflet', false);
        $response->assertDontSee('data-kk-location-map', false);
        $response->assertDontSee('cultural-location-map', false);
    }

    public function test_public_detail_hides_directions_without_complete_coordinates_or_for_manual_location(): void
    {
        $withoutCoords = CulturalLocation::create([
            'naziv' => 'Lokacija bez koordinata',
            'status' => CulturalLocation::STATUS_ACTIVE,
        ]);
        $entry = $this->makePublishedEntry('Bez navigacije');
        $this->makeOccurrence($entry, [
            'datum' => '2026-12-30',
            'location_id' => $withoutCoords->id,
        ]);
        $this->makeOccurrence($entry, [
            'datum' => '2026-12-31',
            'location_manual_name' => 'Ručna lokacija',
        ]);

        $response = $this->get(route('cultural-calendar.show', $entry->id));
        $response->assertOk();
        $response->assertSee('Lokacija bez koordinata', false);
        $response->assertSee('Ručna lokacija', false);
        $response->assertDontSee('Uputstva za dolazak', false);
        $response->assertDontSee('google.com/maps/dir', false);
    }

    public function test_each_occurrence_uses_coordinates_of_its_own_catalog_location(): void
    {
        $first = $this->makeLocatedPlace('Prva lokacija', '42.4247000', '18.7712000');
        $second = $this->makeLocatedPlace('Druga lokacija', '42.4300000', '18.7700000');
        $entry = $this->makePublishedEntry('Dva termina');
        $this->makeOccurrence($entry, [
            'datum' => '2026-12-30',
            'location_id' => $first->id,
        ]);
        $this->makeOccurrence($entry, [
            'datum' => '2026-12-31',
            'location_id' => $second->id,
        ]);

        $response = $this->get(route('cultural-calendar.show', $entry->id));
        $response->assertOk();
        $response->assertSee(rawurlencode('42.4247000,18.7712000'), false);
        $response->assertSee(rawurlencode('42.4300000,18.7700000'), false);
        $this->assertSame(2, substr_count($response->getContent(), 'Uputstva za dolazak'));
    }

    public function test_map_defaults_follow_osm_policy_and_kotor_view(): void
    {
        $this->assertSame('https://tile.openstreetmap.org/{z}/{x}/{y}.png', config('cultural_map.tile_url'));
        $this->assertStringContainsString('OpenStreetMap', (string) config('cultural_map.attribution'));
        $this->assertStringContainsString('https://www.openstreetmap.org/copyright', (string) config('cultural_map.attribution'));
        $this->assertEqualsWithDelta(42.4247, (float) config('cultural_map.default_lat'), 0.0000001);
        $this->assertEqualsWithDelta(18.7712, (float) config('cultural_map.default_lng'), 0.0000001);
    }

    private function makeLocatedPlace(
        string $naziv = 'Katedrala',
        string $latitude = '42.4247000',
        string $longitude = '18.7712000'
    ): CulturalLocation {
        return CulturalLocation::create([
            'naziv' => $naziv,
            'status' => CulturalLocation::STATUS_ACTIVE,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    private function makePublishedEntry(string $naslov): CulturalEventEntry
    {
        $category = CulturalCategory::create([
            'naziv' => 'CR017 '.$naslov,
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);

        return CulturalEventEntry::create([
            'naslov' => $naslov,
            'status' => CulturalEventEntry::STATUS_PUBLISHED,
            'created_by' => $this->editor->id,
            'category_id' => $category->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeOccurrence(CulturalEventEntry $entry, array $attributes): CulturalOccurrence
    {
        return CulturalOccurrence::create(array_merge([
            'event_entry_id' => $entry->id,
            'cjelodnevno' => true,
            'status' => CulturalOccurrence::STATUS_PLANNED,
        ], $attributes));
    }
}
