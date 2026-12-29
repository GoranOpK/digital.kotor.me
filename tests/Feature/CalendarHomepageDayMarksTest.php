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
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarHomepageDayMarksTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regularUser;

    private CulturalOrganizer $organizer;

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
        $this->regularUser = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->organizer = $this->makeOrganizer();
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $this->moderator->id,
            'organizer_id' => $this->organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_moderator_and_editor_dialog_shows_the_date_only_in_the_title(): void
    {
        foreach ([$this->moderator, $this->editor] as $user) {
            $html = $this->actingAs($user)
                ->get(route('cultural-calendar.index'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('id="kk-mod-day-title"', $html);
            $this->assertStringNotContainsString('kk-day-kicker', $html);
            $this->assertStringContainsString("title.textContent = parts.length === 3 ? parts[2] + '.' + parts[1] + '.' + parts[0] : date;", $html);
            $template = $this->template($html, '2026-12-20');
            $this->assertStringNotContainsString('20.12.2026', $template);
        }
    }

    public function test_calendar_count_includes_only_public_events_and_keeps_manifestations_in_the_dialog(): void
    {
        $this->publishedEvent('Samostalni koncert', '2026-12-16');
        $this->publishedEvent('Jedan koncert', '2026-12-20');
        $this->publishedEvent('Drugi koncert', '2026-12-22');
        $linkedSameDay = $this->publishedEvent('Povezani koncert', '2026-12-22');

        $manifestation = CulturalManifestation::create([
            'naziv' => 'Ručni festival',
            'status' => CulturalManifestation::STATUS_PUBLISHED,
            'period_start' => '2026-12-18',
            'period_end' => '2026-12-22',
            'created_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        $linkedSameDay->update(['manifestation_id' => $manifestation->id]);

        $automatic = CulturalManifestation::create([
            'naziv' => 'Automatski program',
            'status' => CulturalManifestation::STATUS_PUBLISHED,
            'created_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        $linked = $this->publishedEvent('Izvedeni događaj', '2026-12-24');
        $linked->update(['manifestation_id' => $automatic->id]);
        CulturalOccurrence::create([
            'event_entry_id' => $linked->id,
            'datum' => '2026-12-24',
            'vrijeme_od' => '20:00:00',
            'cjelodnevno' => false,
            'status' => CulturalOccurrence::STATUS_PLANNED,
            'location_manual_name' => 'Trg',
        ]);

        foreach ([$this->moderator, $this->editor, $this->regularUser] as $user) {
            $html = $this->actingAs($user)
                ->get(route('cultural-calendar.index'))
                ->assertOk()
                ->getContent();

            $this->assertStringNotContainsString('kk-calendar-legend', $html);
            $this->assertStringNotContainsString('kk-day-manifestation', $html);
            $this->assertStringNotContainsString('kk-weekday-short', $html);
            $this->assertStringContainsString('>Ponedeljak</div>', $html);

            $cell = $user->is($this->regularUser)
                ? fn (string $date): string => $this->publicDayCell($html, $date)
                : fn (string $date): string => $this->dayCell($html, $date);

            $eventOnly = $cell('2026-12-16');
            $this->assertStringContainsString('has-event-1', $eventOnly);
            $this->assertStringContainsString('>1</span>', $eventOnly);

            $eventAndManifestation = $cell('2026-12-20');
            $this->assertStringContainsString('has-event-1', $eventAndManifestation);
            $this->assertStringContainsString('>1</span>', $eventAndManifestation);

            $twoEvents = $cell('2026-12-22');
            $this->assertStringContainsString('has-event-2plus', $twoEvents);
            $this->assertStringContainsString('>2</span>', $twoEvents);

            $manifestationOnly = $cell('2026-12-18');
            $this->assertStringNotContainsString('has-event-1', $manifestationOnly);
            $this->assertStringNotContainsString('has-event-2plus', $manifestationOnly);
            $this->assertStringNotContainsString('kk-day-count', $manifestationOnly);

            $linkedOnce = $cell('2026-12-24');
            $this->assertStringContainsString('has-event-1', $linkedOnce);
            $this->assertStringContainsString('>1</span>', $linkedOnce);

            $empty = $cell('2026-12-25');
            $this->assertStringNotContainsString('has-event-1', $empty);
            $this->assertStringNotContainsString('has-event-2plus', $empty);
            $this->assertStringNotContainsString('kk-day-count', $empty);
        }

        $moderatorHtml = $this->actingAs($this->moderator)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();
        $manifestationDay = $this->template($moderatorHtml, '2026-12-18');
        $this->assertStringContainsString('Ručni festival', $manifestationDay);
        $this->assertStringContainsString('Nema događaja za ovaj datum.', $manifestationDay);

        $linkedDay = $this->template($moderatorHtml, '2026-12-24');
        $this->assertStringContainsString('Izvedeni događaj', $linkedDay);
        $this->assertStringContainsString('Automatski program', $linkedDay);
        $this->assertSame(1, substr_count($linkedDay, 'Izvedeni događaj'));
    }

    private function dayCell(string $html, string $date): string
    {
        $matched = preg_match(
            '/<div class="kk-day[^"]*"[^>]*>\s*<button type="button" class="kk-day-link" data-kk-day-open="'.preg_quote($date, '/').'">.*?<\/div>/s',
            $html,
            $matches
        );
        $this->assertSame(1, $matched, 'Nedostaje ćelija za '.$date);

        return $matches[0];
    }

    private function publicDayCell(string $html, string $date): string
    {
        $day = (string) (int) substr($date, -2);
        $matched = preg_match(
            '/<div class="kk-day(?! placeholder)[^"]*">\s*(?:<a\b[^>]*>|<span\b[^>]*>)'.$day.'<\/(?:a|span)>.*?<\/div>/s',
            $html,
            $matches
        );
        $this->assertSame(1, $matched, 'Nedostaje javna ćelija za '.$date);

        return $matches[0];
    }

    private function template(string $html, string $date): string
    {
        $matched = preg_match('/<template id="kk-day-tpl-'.preg_quote($date, '/').'">(.*?)<\/template>/s', $html, $matches);
        $this->assertSame(1, $matched, 'Nedostaje dijalog za '.$date);

        return $matches[1];
    }

    private function publishedEvent(string $title, string $date): CulturalEventEntry
    {
        $entry = CulturalEventEntry::create([
            'naslov' => $title,
            'status' => CulturalEventEntry::STATUS_PUBLISHED,
            'organizer_id' => $this->organizer->id,
            'created_by' => $this->editor->id,
            'last_modified_by' => $this->editor->id,
            'published_at' => now(),
        ]);
        CulturalOccurrence::create([
            'event_entry_id' => $entry->id,
            'datum' => $date,
            'vrijeme_od' => '18:00:00',
            'cjelodnevno' => false,
            'status' => CulturalOccurrence::STATUS_PLANNED,
            'location_manual_name' => 'Trg',
        ]);

        return $entry;
    }

    private function makeOrganizer(): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->moderator->id,
            'proposed_moderator_is_submitter' => false,
            'proposed_naziv' => 'Organizator oznaka',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => 'Organizator oznaka',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
