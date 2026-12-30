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
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr015GuestPublicAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $regular;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));

        $this->regular = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'email_verified_at' => now(),
        ]);
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_can_open_all_public_pages_without_login_redirect(): void
    {
        $event = $this->makePublishedEvent('CR015 JAVNI DOGADJAJ', '2026-12-26');
        $archived = $this->makeArchivedEvent('CR015 ARHIVSKI DOGADJAJ', '2026-11-01');
        $manifestation = $this->makeManifestation('CR015 JAVNA MANIFESTACIJA');

        $this->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('CR015 JAVNI DOGADJAJ', false)
            ->assertSee('Prijava', false)
            ->assertDontSee('Zahtjev za Organizatora', false)
            ->assertDontSee('Urednički portal', false)
            ->assertDontSee('Kontrolna tabla', false)
            ->assertDontSee('Moderiranje', false)
            ->assertDontSee('data-kk-pending-inbox', false)
            ->assertDontSee(route('newsletter.settings'), false);

        $this->get(route('cultural-calendar.index', ['date' => '2026-12-26']))
            ->assertOk()
            ->assertSee('CR015 JAVNI DOGADJAJ', false)
            ->assertDontSee('id="kk-mod-day-dialog"', false);

        $this->get(route('cultural-calendar.events'))
            ->assertOk()
            ->assertSee('CR015 JAVNI DOGADJAJ', false);

        $this->get(route('cultural-calendar.show', $event))
            ->assertOk()
            ->assertSee('CR015 JAVNI DOGADJAJ', false);

        $this->get(route('cultural-calendar.day', '2026-12-26'))
            ->assertOk()
            ->assertSee('CR015 JAVNI DOGADJAJ', false);

        $this->get(route('cultural-calendar.archive'))
            ->assertOk()
            ->assertSee('CR015 ARHIVSKI DOGADJAJ', false);

        $this->get(route('cultural-calendar.manifestations'))
            ->assertOk()
            ->assertSee('CR015 JAVNA MANIFESTACIJA', false);

        $this->get(route('cultural-calendar.manifestation', $manifestation))
            ->assertOk()
            ->assertSee('CR015 JAVNA MANIFESTACIJA', false)
            ->assertSee('Program', false);

        $this->assertNotNull($archived);
    }

    public function test_guest_cannot_open_non_public_content_by_direct_url(): void
    {
        $draft = $this->makeEvent(CulturalEventEntry::STATUS_DRAFT, 'CR015 NACRT');
        $pending = $this->makeEvent(CulturalEventEntry::STATUS_PENDING_APPROVAL, 'CR015 NA ODOBRENJU');
        $rejected = $this->makeEvent(CulturalEventEntry::STATUS_REJECTED, 'CR015 ODBIJEN');
        $draftMf = $this->makeManifestation('CR015 MF NACRT', CulturalManifestation::STATUS_DRAFT);
        $pendingMf = $this->makeManifestation('CR015 MF NA ODOBRENJU', CulturalManifestation::STATUS_PENDING_APPROVAL);

        $this->get(route('cultural-calendar.show', $draft))->assertNotFound();
        $this->get(route('cultural-calendar.show', $pending))->assertNotFound();
        $this->get(route('cultural-calendar.show', $rejected))->assertNotFound();
        $this->get(route('cultural-calendar.manifestation', $draftMf))->assertNotFound();
        $this->get(route('cultural-calendar.manifestation', $pendingMf))->assertNotFound();

        $this->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertDontSee('CR015 NACRT', false)
            ->assertDontSee('CR015 NA ODOBRENJU', false)
            ->assertDontSee('CR015 ODBIJEN', false)
            ->assertDontSee('CR015 MF NACRT', false)
            ->assertDontSee('CR015 MF NA ODOBRENJU', false);
    }

    public function test_guest_is_redirected_from_protected_editorial_moderator_and_admin_routes(): void
    {
        $this->get(route('cultural-organizer-creation-requests.create'))->assertRedirect(route('login'));
        $this->get(route('cultural-moderator-workspace.index'))->assertRedirect(route('login'));
        $this->get(route('cultural-moderator-dashboard.index'))->assertRedirect(route('login'));
        $this->get(route('cultural-editorial-dashboard.index'))->assertRedirect(route('login'));
        $this->get(route('cultural-event-entries.index'))->assertRedirect(route('login'));
        $this->get(route('cultural-event-entries.create'))->assertRedirect(route('login'));
        $this->get(route('cultural-manifestations.index'))->assertRedirect(route('login'));
        $this->get(route('cultural-locations.index'))->assertRedirect(route('login'));
        $this->get(route('newsletter.settings'))->assertRedirect(route('login'));
        $this->get(route('admin.cultural-activity.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get('/competitions')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_write_or_submit_without_authentication(): void
    {
        $this->post(route('cultural-organizer-creation-requests.store'), [
            'proposed_naziv' => 'Gost Org',
        ])->assertRedirect(route('login'));

        $this->post(route('cultural-event-entries.store'), [
            'naslov' => 'Gost događaj',
        ])->assertRedirect(route('login'));

        $this->post(route('cultural-moderator-events.store'), [
            'naslov' => 'Gost moderatorski događaj',
        ])->assertRedirect(route('login'));

        $this->post(route('cultural-manifestations.store'), [
            'naziv' => 'Gost manifestacija',
        ])->assertRedirect(route('login'));

        $this->post(route('newsletter.subscribe'), [
            'scope_mode' => 'all_events',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, CulturalEventEntry::query()->where('naslov', 'Gost događaj')->count());
        $this->assertSame(0, CulturalManifestation::query()->where('naziv', 'Gost manifestacija')->count());
    }

    public function test_logged_in_regular_user_keeps_public_access_and_protected_actions(): void
    {
        $event = $this->makePublishedEvent('CR015 KORISNIK DOGADJAJ', '2026-12-26');

        $this->actingAs($this->regular)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('CR015 KORISNIK DOGADJAJ', false)
            ->assertSee('Zahtjev za Organizatora', false)
            ->assertSee(route('newsletter.settings'), false)
            ->assertDontSee('Urednički portal', false)
            ->assertDontSee('data-kk-pending-inbox', false)
            ->assertDontSee('data-kk-nav="prijava"', false);

        $this->actingAs($this->regular)
            ->get(route('cultural-calendar.show', $event))
            ->assertOk();

        $this->actingAs($this->regular)
            ->get(route('cultural-organizer-creation-requests.create'))
            ->assertOk();

        $this->actingAs($this->regular)
            ->get(route('cultural-editorial-dashboard.index'))
            ->assertForbidden();

        $this->actingAs($this->regular)
            ->get(route('cultural-event-entries.create'))
            ->assertForbidden();
    }

    public function test_editor_keeps_public_portal_and_editorial_redirect_on_day_route(): void
    {
        $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('Urednički portal', false)
            ->assertSee('id="kk-mod-day-dialog"', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-calendar.day', '2026-12-26'))
            ->assertRedirect(route('cultural-event-entries.create', ['datum' => '2026-12-26']));
    }

    public function test_public_cover_and_cr014_section_remain_visible_to_guest(): void
    {
        $this->makeManifestation('CR015 NASLOVNA MF');
        $event = $this->makePublishedEvent('CR015 COVER DOGADJAJ', '2026-12-26', ['featured' => true]);

        $home = $this->get(route('cultural-calendar.index'));
        $home->assertOk();
        $home->assertSee('Aktuelne i najavljene manifestacije', false);
        $home->assertSee('CR015 NASLOVNA MF', false);
        $home->assertSee('object-fit: contain', false);

        $detail = $this->get(route('cultural-calendar.show', $event));
        $detail->assertOk();
        $detail->assertSee('kk-show-photo', false);
        $detail->assertSee('440px', false);
    }

    private function makePublishedEvent(string $naslov, string $datum, array $extra = []): CulturalEventEntry
    {
        $entry = $this->makeEvent(CulturalEventEntry::STATUS_PUBLISHED, $naslov, $extra);
        CulturalOccurrence::create([
            'event_entry_id' => $entry->id,
            'datum' => $datum,
            'cjelodnevno' => true,
            'status' => CulturalOccurrence::STATUS_PLANNED,
        ]);

        return $entry;
    }

    private function makeArchivedEvent(string $naslov, string $datum): CulturalEventEntry
    {
        $entry = $this->makeEvent(CulturalEventEntry::STATUS_ARCHIVED, $naslov, [
            'archived_from_status' => CulturalEventEntry::STATUS_PUBLISHED,
        ]);
        CulturalOccurrence::create([
            'event_entry_id' => $entry->id,
            'datum' => $datum,
            'cjelodnevno' => true,
            'status' => CulturalOccurrence::STATUS_FINISHED,
        ]);

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function makeEvent(string $status, string $naslov, array $extra = []): CulturalEventEntry
    {
        return CulturalEventEntry::create(array_merge([
            'naslov' => $naslov,
            'status' => $status,
            'created_by' => $this->editor->id,
            'featured' => false,
        ], $extra));
    }

    private function makeManifestation(string $naziv, string $status = CulturalManifestation::STATUS_PUBLISHED): CulturalManifestation
    {
        return CulturalManifestation::create([
            'naziv' => $naziv,
            'status' => $status,
            'period_start' => '2026-12-20',
            'period_end' => '2026-12-31',
            'created_by' => $this->editor->id,
            'published_at' => $status === CulturalManifestation::STATUS_PUBLISHED ? now() : null,
        ]);
    }
}
