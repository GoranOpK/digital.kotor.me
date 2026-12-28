<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr019HomepageEventCardsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:00:00', config('app.timezone')));

        $this->user = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'email_verified_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_featured_and_upcoming_cards_share_compact_horizontal_markup(): void
    {
        $featured = $this->makePublished('CR019 ISTAKNUTI', [
            'featured' => true,
            'opis' => 'CR019_OPIS_NE_SMIJE_BITI_NA_KARTICI',
        ]);
        $this->makeOccurrence($featured, [
            'datum' => '2026-12-30',
            'vrijeme_od' => '19:30:00',
            'cjelodnevno' => false,
            'location_manual_name' => 'Trg od oružja',
        ]);

        $upcoming = $this->makePublished('CR019 NAREDNI');
        $this->makeOccurrence($upcoming, [
            'datum' => '2026-12-29',
            'vrijeme_od' => '18:00:00',
            'cjelodnevno' => false,
            'location_manual_name' => 'Pjaca od kina',
        ]);

        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));
        $response->assertOk();

        $html = (string) $response->getContent();
        $featuredHtml = $this->sectionHtml($html, 'kk-featured-wrap');
        $upcomingHtml = $this->upcomingHtml($html);

        $this->assertStringContainsString('kk-home-event-card', $featuredHtml);
        $this->assertStringContainsString('kk-home-event-photo', $featuredHtml);
        $this->assertStringContainsString('kk-home-event-card', $upcomingHtml);
        $this->assertStringContainsString('kk-home-event-photo', $upcomingHtml);
        $this->assertStringContainsString('CR019 ISTAKNUTI', $featuredHtml);
        $this->assertStringContainsString('30.12.2026', $featuredHtml);
        $this->assertStringContainsString('19:30', $featuredHtml);
        $this->assertStringContainsString('Trg od oružja', $featuredHtml);
        $this->assertStringContainsString('CR019 NAREDNI', $upcomingHtml);
        $this->assertStringContainsString('29.12.2026', $upcomingHtml);
        $this->assertStringContainsString('18:00', $upcomingHtml);
        $this->assertStringContainsString('Pjaca od kina', $upcomingHtml);
        $this->assertStringNotContainsString('CR019_OPIS_NE_SMIJE_BITI_NA_KARTICI', $html);
        $this->assertStringNotContainsString('kk-feature-desc', $html);
        $this->assertStringNotContainsString('kk-feature-image', $html);
        $this->assertStringNotContainsString('kk-feature-card', $html);

        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/kalendar-kulture\/dogadjaj\/'.$featured->id.'[^"]*"/',
            $featuredHtml
        );
        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/kalendar-kulture\/dogadjaj\/'.$upcoming->id.'[^"]*"/',
            $upcomingHtml
        );
        $this->assertStringContainsString('kk-home-event-link', $featuredHtml);
        $this->assertStringContainsString('kk-public-status-badge--card', $featuredHtml);
        $this->assertStringContainsString('kk-public-status-badge--card', $upcomingHtml);
    }

    public function test_compact_card_css_keeps_equal_photo_size_contain_and_unstacked_panel(): void
    {
        $entry = $this->makePublished('CR019 CSS', ['featured' => true]);
        $this->makeOccurrence($entry, ['datum' => '2026-12-30']);

        $html = (string) $this->actingAs($this->user)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('width: 96px', $html);
        $this->assertStringContainsString('height: 96px', $html);
        $this->assertStringContainsString('object-fit: contain', $html);
        $this->assertStringContainsString('align-items: start', $html);
        $this->assertStringContainsString('align-self: start', $html);
        $this->assertStringContainsString('minmax(0, 1.2fr) minmax(0, .8fr)', $html);
        $this->assertStringContainsString('text-overflow: ellipsis', $html);
        $this->assertStringContainsString('-webkit-line-clamp: 2', $html);
        $this->assertStringNotContainsString('object-fit: cover', $html);
        $this->assertStringNotContainsString('aspect-ratio: 1 / 1', $html);
    }

    public function test_one_two_and_three_featured_cards_keep_limit_and_order(): void
    {
        $first = $this->makePublished('CR019 FEAT A', ['featured' => true]);
        $this->makeOccurrence($first, ['datum' => '2026-12-29']);

        $one = $this->featuredSection();
        $this->assertSame(1, substr_count($one, 'kk-home-event-card'));
        $this->assertStringContainsString('CR019 FEAT A', $one);

        $second = $this->makePublished('CR019 FEAT B', ['featured' => true]);
        $this->makeOccurrence($second, ['datum' => '2026-12-30']);

        $two = $this->featuredSection();
        $this->assertSame(2, substr_count($two, 'kk-home-event-card'));
        $this->assertTrue(strpos($two, 'CR019 FEAT A') < strpos($two, 'CR019 FEAT B'));

        $third = $this->makePublished('CR019 FEAT C', ['featured' => true]);
        $this->makeOccurrence($third, ['datum' => '2026-12-31']);
        $fourth = $this->makePublished('CR019 FEAT D', ['featured' => true]);
        $this->makeOccurrence($fourth, ['datum' => '2027-01-02']);

        $three = $this->featuredSection();
        $this->assertSame(3, substr_count($three, 'kk-home-event-card'));
        $this->assertStringContainsString('CR019 FEAT A', $three);
        $this->assertStringContainsString('CR019 FEAT B', $three);
        $this->assertStringContainsString('CR019 FEAT C', $three);
        $this->assertStringNotContainsString('CR019 FEAT D', $three);
        $this->assertTrue(strpos($three, 'CR019 FEAT A') < strpos($three, 'CR019 FEAT B'));
        $this->assertTrue(strpos($three, 'CR019 FEAT B') < strpos($three, 'CR019 FEAT C'));
    }

    public function test_featured_empty_state_is_discreet_text_without_large_photo(): void
    {
        $html = (string) $this->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('Trenutno nema istaknutih događaja.', false)
            ->getContent();

        $featuredHtml = $this->sectionHtml($html, 'kk-featured-wrap');
        $this->assertStringContainsString('kk-home-event-empty', $featuredHtml);
        $this->assertStringContainsString('Trenutno nema istaknutih događaja.', $featuredHtml);
        $this->assertStringNotContainsString('<img', $featuredHtml);
        $this->assertStringNotContainsString('kalendar-kulture-default-event.png', $featuredHtml);
        $this->assertStringNotContainsString('kk-feature-image', $featuredHtml);
    }

    public function test_long_titles_and_locations_remain_on_compact_cards(): void
    {
        $longTitle = 'CR019 '.trim(str_repeat('Dugačak naslov događaja ', 8));
        $longLocation = 'CR019 '.trim(str_repeat('Veoma duga lokacija održavanja ', 8));
        $entry = $this->makePublished($longTitle, ['featured' => true]);
        $this->makeOccurrence($entry, [
            'datum' => '2026-12-30',
            'location_manual_name' => $longLocation,
        ]);

        $featuredHtml = $this->featuredSection();
        $this->assertStringContainsString($longTitle, $featuredHtml);
        $this->assertStringContainsString($longLocation, $featuredHtml);
        $this->assertStringContainsString('kk-home-event-name', $featuredHtml);
        $this->assertStringContainsString('kk-home-event-meta', $featuredHtml);
    }

    public function test_guest_sees_shared_cards_and_public_detail_links(): void
    {
        $entry = $this->makePublished('CR019 GOST', ['featured' => true]);
        $this->makeOccurrence($entry, ['datum' => '2026-12-30']);

        $response = $this->get(route('cultural-calendar.index'));
        $response->assertOk();
        $response->assertSee('CR019 GOST', false);
        $response->assertSee('kk-home-event-card', false);
        $response->assertSee(route('cultural-calendar.show', $entry), false);
        $response->assertDontSee('Upravljanje događajima', false);
    }

    public function test_upcoming_empty_state_and_show_all_link_are_preserved(): void
    {
        $response = $this->actingAs($this->user)->get(route('cultural-calendar.index'));
        $response->assertOk();
        $response->assertSee('Naredni događaji', false);
        $response->assertSee('Nema narednih događaja.', false);
        $response->assertSee('Prikaži sve događaje', false);
        $response->assertSee(route('cultural-calendar.events'), false);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function makePublished(string $naslov, array $extra = []): CulturalEventEntry
    {
        return CulturalEventEntry::create(array_merge([
            'naslov' => $naslov,
            'status' => CulturalEventEntry::STATUS_PUBLISHED,
            'created_by' => $this->user->id,
            'featured' => false,
        ], $extra));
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

    private function featuredSection(): string
    {
        $html = (string) $this->actingAs($this->user)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();

        return $this->sectionHtml($html, 'kk-featured-wrap');
    }

    private function sectionHtml(string $html, string $class): string
    {
        $this->assertTrue(
            preg_match(
                '/<aside class="kk-card '.$class.'">([\s\S]*?)<\/aside>/u',
                $html,
                $matches
            ) === 1,
            'Sekcija '.$class.' mora postojati.'
        );

        return $matches[1];
    }

    private function upcomingHtml(string $html): string
    {
        $this->assertTrue(
            preg_match(
                '/<div class="kk-upcoming">([\s\S]*?)<\/div>\s*<\/article>/u',
                $html,
                $matches
            ) === 1,
            'Sekcija Naredni događaji mora postojati.'
        );

        return $matches[1];
    }
}
