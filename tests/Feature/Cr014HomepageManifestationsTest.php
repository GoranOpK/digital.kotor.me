<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalMedia;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr014HomepageManifestationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));

        $this->user = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'email_verified_at' => now(),
        ]);
        $this->creator = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_selection_sorts_in_progress_before_nearest_upcoming_and_limits_to_three(): void
    {
        $this->makePublished('CR014 U TOKU RANIJE', '2026-12-01', '2026-12-31');
        $this->makePublished('CR014 U TOKU KASNIJE', '2026-12-10', '2026-12-31');
        $this->makePublished('CR014 NAJBLIZA', '2026-12-26', '2026-12-28');
        $this->makePublished('CR014 DALJA', '2026-12-29', '2026-12-31');
        $this->makePublished('CR014 ISTEKLA', '2026-11-01', '2026-12-01');
        $this->makePublished('CR014 NACRT', '2026-12-25', '2026-12-31', CulturalManifestation::STATUS_DRAFT);
        $this->makePublished('CR014 OTKAZANA', '2026-12-25', '2026-12-31', CulturalManifestation::STATUS_CANCELLED);
        $this->makePublished('CR014 ARHIVA', '2026-12-25', '2026-12-31', CulturalManifestation::STATUS_ARCHIVED);

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertNotFalse($html);
        $response->assertSee('Aktuelne i najavljene manifestacije', false);
        $response->assertSee('CR014 U TOKU RANIJE', false);
        $response->assertSee('CR014 U TOKU KASNIJE', false);
        $response->assertSee('CR014 NAJBLIZA', false);
        $response->assertDontSee('CR014 DALJA', false);
        $response->assertDontSee('CR014 ISTEKLA', false);
        $response->assertDontSee('CR014 NACRT', false);
        $response->assertDontSee('CR014 OTKAZANA', false);
        $response->assertDontSee('CR014 ARHIVA', false);

        $earlier = strpos($html, 'CR014 U TOKU RANIJE');
        $later = strpos($html, 'CR014 U TOKU KASNIJE');
        $nearest = strpos($html, 'CR014 NAJBLIZA');
        $this->assertNotFalse($earlier);
        $this->assertNotFalse($later);
        $this->assertNotFalse($nearest);
        $this->assertLessThan($later, $earlier);
        $this->assertLessThan($nearest, $later);
        $this->assertSame(3, substr_count($html, 'class="kk-mf-home-card"'));
        $this->assertStringContainsString('data-count="3"', $html);
        $response->assertSee('U toku', false);
        $response->assertSee('Predstoji', false);
    }

    public function test_empty_section_is_hidden_while_event_calendar_stats_remain(): void
    {
        $event = CulturalEventEntry::create([
            'naslov' => 'CR014 DOGADJAJ',
            'status' => CulturalEventEntry::STATUS_PUBLISHED,
            'created_by' => $this->creator->id,
            'published_at' => now(),
        ]);
        CulturalOccurrence::create([
            'event_entry_id' => $event->id,
            'datum' => '2026-12-25',
            'cjelodnevno' => true,
            'status' => CulturalOccurrence::STATUS_PLANNED,
        ]);

        $this->makePublished('CR014 ISTEKLA PRAZNA', '2026-11-01', '2026-12-01');
        $this->makePublished('CR014 NACRT PRAZNA', '2026-12-25', '2026-12-31', CulturalManifestation::STATUS_DRAFT);

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertNotFalse($html);
        $response->assertDontSee('Aktuelne i najavljene manifestacije', false);
        $response->assertDontSee('Sve manifestacije', false);
        $response->assertDontSee('CR014 ISTEKLA PRAZNA', false);
        $response->assertDontSee('CR014 NACRT PRAZNA', false);
        $this->assertStringNotContainsString('<section class="kk-mf-home"', $html);
        $this->assertStringNotContainsString('<div class="kk-mf-home-panel">', $html);
        $this->assertStringNotContainsString('class="kk-mf-home-card"', $html);
        $response->assertSee('Danas', false);
        $response->assertSee('1 događaja', false);
        $response->assertSee('Istaknuti događaji', false);
        $response->assertSee('Ponedeljak', false);
        $response->assertSee('CR014 DOGADJAJ', false);

        $statsPos = strpos($html, '<section class="kk-grid-3">');
        $bottomPos = strpos($html, '<section class="kk-bottom">');
        $featuredPos = strpos($html, 'Istaknuti događaji');
        $this->assertNotFalse($statsPos);
        $this->assertNotFalse($bottomPos);
        $this->assertNotFalse($featuredPos);
        $this->assertGreaterThan($statsPos, $bottomPos);
        $this->assertGreaterThan($bottomPos, $featuredPos);
        $betweenStatsAndCalendar = substr($html, $statsPos, $bottomPos - $statsPos);
        $this->assertStringNotContainsString('kk-mf-home', $betweenStatsAndCalendar);
        $this->assertStringNotContainsString('Aktuelne i najavljene manifestacije', $betweenStatsAndCalendar);
        $this->assertStringNotContainsString('Sve manifestacije', $betweenStatsAndCalendar);
    }

    public function test_card_links_to_public_detail_and_all_manifestations_list(): void
    {
        $organizer = $this->makeOrganizer('CR014 Organizator');
        $cover = CulturalMedia::create([
            'naziv' => 'CR014 cover',
            'namjena' => CulturalMedia::PURPOSE_MANIFESTATION_COVER,
            'status' => CulturalMedia::STATUS_ACTIVE,
            'alt_tekst' => 'CR014 cover',
            'originalni_naziv' => 'cover.png',
            'interni_naziv' => 'cover.png',
            'mime' => 'image/png',
            'format' => 'png',
            'velicina' => 12,
            'storage_path' => 'cultural-media/cr014-cover.png',
            'creator_id' => $this->creator->id,
        ]);
        $manifestation = $this->makePublished('CR014 KARTICA', '2026-12-20', '2026-12-28', CulturalManifestation::STATUS_PUBLISHED, [
            'organizer_id' => $organizer->id,
            'cover_media_id' => $cover->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));

        $response->assertOk();
        $response->assertSee('CR014 KARTICA', false);
        $response->assertSee('U toku', false);
        $response->assertSee('20.12.2026 – 28.12.2026', false);
        $response->assertSee('CR014 Organizator', false);
        $response->assertSee('cultural-media/cr014-cover.png', false);
        $response->assertSee('data-count="1"', false);
        $response->assertSee(route('cultural-calendar.manifestation', $manifestation), false);
        $response->assertSee('Sve manifestacije', false);
        $response->assertSee(route('cultural-calendar.manifestations'), false);

        $detail = $this->actingAs($this->user)->get(route('cultural-calendar.manifestation', $manifestation));
        $detail->assertOk();
        $detail->assertSee('CR014 KARTICA', false);
        $detail->assertSee('Program', false);
    }

    public function test_effective_manual_period_is_used_instead_of_expired_occurrences(): void
    {
        $manifestation = $this->makePublished('CR014 RUCNI PERIOD', '2026-12-24', '2026-12-27');
        $event = CulturalEventEntry::create([
            'naslov' => 'CR014 STARI DOGADJAJ',
            'status' => CulturalEventEntry::STATUS_PUBLISHED,
            'manifestation_id' => $manifestation->id,
            'created_by' => $this->creator->id,
            'published_at' => now(),
        ]);
        CulturalOccurrence::create([
            'event_entry_id' => $event->id,
            'datum' => '2026-01-05',
            'cjelodnevno' => true,
            'status' => CulturalOccurrence::STATUS_PLANNED,
        ]);

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));

        $response->assertOk();
        $response->assertSee('CR014 RUCNI PERIOD', false);
        $response->assertSee('24.12.2026 – 27.12.2026', false);
        $response->assertDontSee('05.01.2026', false);
    }

    public function test_public_user_sees_only_published_current_manifestations(): void
    {
        $this->makePublished('CR014 JAVNA', '2026-12-25', '2026-12-26');
        $this->makePublished('CR014 SKRIVENI NACRT', '2026-12-25', '2026-12-26', CulturalManifestation::STATUS_DRAFT);

        $guest = $this->get(route('cultural-calendar.index'));
        $guest->assertOk();
        $guest->assertSee('CR014 JAVNA', false);
        $guest->assertDontSee('CR014 SKRIVENI NACRT', false);
        $guest->assertDontSee('Upravljanje manifestacijama', false);

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));

        $response->assertOk();
        $response->assertSee('CR014 JAVNA', false);
        $response->assertDontSee('CR014 SKRIVENI NACRT', false);
        $response->assertDontSee('Upravljanje manifestacijama', false);
    }

    public function test_default_cover_is_used_when_uploaded_cover_is_absent(): void
    {
        $this->makePublished('CR014 BEZ FOTOGRAFIJE', '2026-12-25', '2026-12-26');

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));

        $response->assertOk();
        $response->assertSee('img/kalendar-kulture/categories/manifestacije.jpg', false);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function makePublished(
        string $naziv,
        string $start,
        string $end,
        string $status = CulturalManifestation::STATUS_PUBLISHED,
        array $extra = []
    ): CulturalManifestation {
        return CulturalManifestation::create(array_merge([
            'naziv' => $naziv,
            'status' => $status,
            'period_start' => $start,
            'period_end' => $end,
            'created_by' => $this->creator->id,
            'published_at' => $status === CulturalManifestation::STATUS_PUBLISHED ? now() : null,
            'cancelled_at' => $status === CulturalManifestation::STATUS_CANCELLED ? now() : null,
            'archived_at' => $status === CulturalManifestation::STATUS_ARCHIVED ? now() : null,
        ], $extra));
    }

    private function makeOrganizer(string $naziv): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->creator->id,
            'proposed_moderator_user_id' => $this->creator->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $naziv,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->creator->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $naziv,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
