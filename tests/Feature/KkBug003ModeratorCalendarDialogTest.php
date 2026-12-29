<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KkBug003ModeratorCalendarDialogTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $guestUser;

    private CulturalOrganizer $ownOrganizer;

    private CulturalOrganizer $otherOrganizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00:00', config('app.timezone')));

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->guestUser = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->ownOrganizer = $this->makeOrganizer('Sopstveni organizator');
        $this->otherOrganizer = $this->makeOrganizer('Tuđi organizator');
        $this->grant($this->moderator, $this->ownOrganizer);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_and_regular_user_keep_existing_day_behavior_and_editor_opens_the_shared_dialog(): void
    {
        $guest = $this->get(route('cultural-calendar.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('id="kk-mod-day-dialog"', $guest);
        $this->assertStringNotContainsString('>Kreiraj događaj<', $guest);

        $regular = $this->actingAs($this->guestUser)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('id="kk-mod-day-dialog"', $regular);
        $this->assertStringNotContainsString('/kalendar-kulture/dan/', $regular);
        $this->assertStringNotContainsString('>Kreiraj događaj<', $regular);

        $superadmin = User::factory()->create([
            'role_id' => Role::where('name', 'superadmin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $super = $this->actingAs($superadmin)->get(route('cultural-calendar.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('id="kk-mod-day-dialog"', $super);

        $editor = $this->actingAs($this->editor)->get(route('cultural-calendar.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="kk-mod-day-dialog"', $editor);
        $this->assertStringNotContainsString('/kalendar-kulture/dan/', $editor);
        $editorToday = $this->template($editor, '2026-12-17');
        $this->assertStringContainsString(route('cultural-event-entries.create', ['datum' => '2026-12-17']), $editorToday);
        $this->assertStringContainsString(route('cultural-manifestations.create', ['datum' => '2026-12-17']), $editorToday);
        $this->assertStringNotContainsString(route('cultural-moderator-events.create', ['datum' => '2026-12-17']), $editorToday);
        $this->assertStringNotContainsString(route('cultural-moderator-manifestations.create', ['datum' => '2026-12-17']), $editorToday);

        $this->actingAs($this->editor)
            ->get(route('cultural-calendar.day', ['date' => '2026-12-20']))
            ->assertRedirect(route('cultural-event-entries.create', ['datum' => '2026-12-20']));

        $this->actingAs($this->moderator)
            ->get(route('cultural-calendar.day', ['date' => '2026-12-20']))
            ->assertOk()
            ->assertViewIs('cultural-calendar.day');
    }

    public function test_moderator_dialog_lists_public_content_and_limits_create_actions(): void
    {
        $this->publishedEvent('Tuđi koncert', $this->otherOrganizer, '2026-12-20', '18:30:00', 'Trg od oružja');
        $this->publishedEvent('Sopstveni koncert', $this->ownOrganizer, '2026-12-20', '09:00:00', 'Muzej');
        $draft = $this->event('Skriveni nacrt', $this->ownOrganizer, CulturalEventEntry::STATUS_DRAFT);
        $this->occurrence($draft, '2026-12-20', CulturalOccurrence::STATUS_PLANNED);
        $cancelled = $this->publishedEvent('Otkazani termin', $this->ownOrganizer, '2026-12-20', '11:00:00', 'Luka');
        $cancelled->occurrences()->update(['status' => CulturalOccurrence::STATUS_CANCELLED]);
        $postponed = $this->publishedEvent('Odgođeni termin', $this->ownOrganizer, '2026-12-20', '12:00:00', 'Luka');
        $postponed->occurrences()->update(['status' => CulturalOccurrence::STATUS_POSTPONED]);

        CulturalManifestation::create([
            'naziv' => 'Ručni festival',
            'status' => CulturalManifestation::STATUS_PUBLISHED,
            'period_start' => '2026-12-18',
            'period_end' => '2026-12-22',
            'created_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        CulturalManifestation::create([
            'naziv' => 'Granica početka',
            'status' => CulturalManifestation::STATUS_PUBLISHED,
            'period_start' => '2026-12-20',
            'period_end' => '2026-12-20',
            'created_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        CulturalManifestation::create([
            'naziv' => 'Nepotpun period',
            'status' => CulturalManifestation::STATUS_PUBLISHED,
            'period_start' => '2026-12-20',
            'period_end' => null,
            'created_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        $automatic = CulturalManifestation::create([
            'naziv' => 'Automatski program',
            'status' => CulturalManifestation::STATUS_PUBLISHED,
            'created_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        $linked = $this->publishedEvent('Izvedeni događaj', $this->otherOrganizer, '2026-12-01', '15:00:00', 'Porta');
        $linked->update(['manifestation_id' => $automatic->id]);
        CulturalManifestation::create([
            'naziv' => 'Nacrt manifestacije',
            'status' => CulturalManifestation::STATUS_DRAFT,
            'period_start' => '2026-12-20',
            'period_end' => '2026-12-20',
            'created_by' => $this->editor->id,
        ]);

        $html = $this->actingAs($this->moderator)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="kk-mod-day-dialog"', $html);
        $this->assertStringNotContainsString('/kalendar-kulture/dan/', $html);

        $future = $this->template($html, '2026-12-20');
        $this->assertStringContainsString('Tuđi koncert', $future);
        $this->assertStringContainsString('Sopstveni koncert', $future);
        $this->assertStringContainsString('Vrijeme: 18:30', $future);
        $this->assertStringContainsString('Lokacija: Trg od oružja', $future);
        $this->assertStringContainsString('Detalji događaja', $future);
        $this->assertStringContainsString(route('cultural-calendar.show', CulturalEventEntry::query()->where('naslov', 'Tuđi koncert')->firstOrFail()), $future);
        $this->assertStringNotContainsString('Skriveni nacrt', $future);
        $this->assertStringNotContainsString('Otkazani termin', $future);
        $this->assertStringNotContainsString('Odgođeni termin', $future);
        $this->assertStringContainsString('Ručni festival', $future);
        $this->assertStringContainsString('18.12.2026 – 22.12.2026', $future);
        $this->assertStringContainsString('Granica početka', $future);
        $this->assertStringContainsString('Program manifestacije', $future);
        $this->assertStringContainsString(route('cultural-calendar.manifestation', CulturalManifestation::query()->where('naziv', 'Ručni festival')->firstOrFail()), $future);
        $this->assertStringNotContainsString('Nepotpun period', $future);
        $this->assertStringNotContainsString('Automatski program', $future);
        $this->assertStringNotContainsString('Nacrt manifestacije', $future);
        $this->assertStringNotContainsString('cultural-moderator-events/'.$linked->id.'/edit', $future);
        $this->assertStringContainsString('>Kreiraj događaj<', $future);
        $this->assertStringContainsString('>Kreiraj manifestaciju<', $future);
        $this->assertStringContainsString(route('cultural-moderator-events.create', ['datum' => '2026-12-20']), $future);
        $this->assertStringContainsString(route('cultural-moderator-manifestations.create', ['datum' => '2026-12-20']), $future);

        $past = $this->template($html, '2026-12-01');
        $this->assertStringContainsString('Izvedeni događaj', $past);
        $this->assertStringContainsString('Automatski program', $past);
        $this->assertStringContainsString('01.12.2026 – 01.12.2026', $past);
        $this->assertStringNotContainsString('>Kreiraj događaj<', $past);
        $this->assertStringNotContainsString('>Kreiraj manifestaciju<', $past);

        $empty = $this->template($html, '2026-12-24');
        $this->assertStringContainsString('Nema događaja ni manifestacija za ovaj datum.', $empty);
        $this->assertStringContainsString('>Kreiraj događaj<', $empty);
    }

    public function test_editor_role_takes_priority_when_the_same_user_also_has_a_moderator_grant(): void
    {
        $this->grant($this->editor, $this->ownOrganizer);

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();
        $today = $this->template($html, '2026-12-17');
        $past = $this->template($html, '2026-12-01');

        $this->assertStringContainsString(route('cultural-event-entries.create', ['datum' => '2026-12-17']), $today);
        $this->assertStringContainsString(route('cultural-manifestations.create', ['datum' => '2026-12-17']), $today);
        $this->assertStringNotContainsString('cultural-moderator-events', $today);
        $this->assertStringNotContainsString('moderatorske-manifestacije', $today);
        $this->assertStringNotContainsString('>Kreiraj događaj<', $past);

        $this->actingAs($this->moderator)
            ->get(route('cultural-event-entries.create', ['datum' => '2026-12-20']))
            ->assertForbidden();
        $this->actingAs($this->guestUser)
            ->get(route('cultural-manifestations.create', ['datum' => '2026-12-20']))
            ->assertForbidden();
    }

    public function test_moderator_cannot_edit_another_organizers_event_from_the_preview(): void
    {
        $foreign = $this->publishedEvent('Tuđi koncert', $this->otherOrganizer, '2026-12-20', '18:30:00', 'Trg');
        CulturalOrganizerContext::set($this->moderator, $this->ownOrganizer->id);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $foreign))
            ->assertForbidden();
    }

    public function test_calendar_datum_survives_controlled_context_return_only(): void
    {
        $second = $this->makeOrganizer('Drugi organizator');
        $this->grant($this->moderator, $second);
        CulturalOrganizerContext::clear();

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create', ['datum' => '2026-12-20']))
            ->assertOk()
            ->assertSee('name="return" value="event-create"', false)
            ->assertSee('name="datum" value="2026-12-20"', false);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-context.update'), [
                'organizer_id' => $this->ownOrganizer->id,
                'return' => 'event-create',
                'datum' => '2026-12-20',
            ])
            ->assertRedirect(route('cultural-moderator-events.create', ['datum' => '2026-12-20']));

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create', ['datum' => '2026-12-20']))
            ->assertOk()
            ->assertSee('value="2026-12-20"', false);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-context.update'), [
                'organizer_id' => $second->id,
                'return' => 'manifestation-create',
                'datum' => '2026-12-21',
            ])
            ->assertRedirect(route('cultural-moderator-manifestations.create', ['datum' => '2026-12-21']));

        $manifestation = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-manifestations.create', ['datum' => '2026-12-21']))
            ->assertOk()
            ->getContent();
        $this->assertSame(2, substr_count($manifestation, 'value="2026-12-21"'));

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-context.update'), [
                'organizer_id' => $this->ownOrganizer->id,
                'return' => 'https://evil.test/phish',
                'datum' => '2026-12-20',
            ])
            ->assertRedirect(route('cultural-moderator-events.create'))
            ->assertSessionHasErrors('return');

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-context.update'), [
                'organizer_id' => $this->ownOrganizer->id,
                'return' => 'event-create',
                'datum' => '2020-01-01',
            ])
            ->assertRedirect(route('cultural-moderator-events.create'));
    }

    private function template(string $html, string $date): string
    {
        $matched = preg_match('/<template id="kk-day-tpl-'.preg_quote($date, '/').'">(.*?)<\/template>/s', $html, $matches);

        $this->assertSame(1, $matched, 'Nedostaje dijalog za '.$date);

        return $matches[1];
    }

    private function publishedEvent(string $title, CulturalOrganizer $organizer, string $date, string $time, string $location): CulturalEventEntry
    {
        $entry = $this->event($title, $organizer, CulturalEventEntry::STATUS_PUBLISHED);
        $this->occurrence($entry, $date, CulturalOccurrence::STATUS_PLANNED, $time, $location);

        return $entry;
    }

    private function event(string $title, CulturalOrganizer $organizer, string $status): CulturalEventEntry
    {
        return CulturalEventEntry::create([
            'naslov' => $title,
            'status' => $status,
            'organizer_id' => $organizer->id,
            'created_by' => $this->editor->id,
            'last_modified_by' => $this->editor->id,
            'published_at' => $status === CulturalEventEntry::STATUS_PUBLISHED ? now() : null,
        ]);
    }

    private function occurrence(CulturalEventEntry $entry, string $date, string $status, ?string $time = null, ?string $location = null): void
    {
        CulturalOccurrence::create([
            'event_entry_id' => $entry->id,
            'datum' => $date,
            'vrijeme_od' => $time,
            'cjelodnevno' => false,
            'status' => $status,
            'location_manual_name' => $location,
        ]);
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

    private function grant(User $user, CulturalOrganizer $organizer): void
    {
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $user->id,
            'organizer_id' => $organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
    }
}
