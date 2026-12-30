<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalMedia;
use App\Models\CulturalOrganizer;
use App\Models\User;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationPeriodCalculator;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\Support\CreatesManifestationLinkFixtures;
use Tests\TestCase;

/**
 * KK-SEC-002 — autorizacija moderatorskih veza Događaj–Manifestacija.
 */
class KkSec002ManifestationLinkAuthorizationTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use CreatesManifestationLinkFixtures;
    use RefreshDatabase;

    private const ACTIONS = ['link', 'unlink', 'move'];

    private const DRAFT = CulturalEventEntry::STATUS_DRAFT;

    private const PENDING = CulturalEventEntry::STATUS_PENDING_APPROVAL;

    private const PUBLISHED = CulturalEventEntry::STATUS_PUBLISHED;

    private const MF_DRAFT = CulturalManifestation::STATUS_DRAFT;

    private const MF_PENDING = CulturalManifestation::STATUS_PENDING_APPROVAL;

    private const MF_RETURNED = CulturalManifestation::STATUS_RETURNED_FOR_REVISION;

    private const MF_PUBLISHED = CulturalManifestation::STATUS_PUBLISHED;

    private const MF_CANCELLED = CulturalManifestation::STATUS_CANCELLED;

    private const MF_ARCHIVED = CulturalManifestation::STATUS_ARCHIVED;

    private const EDITOR_NOTICE = 'Potrebna je intervencija urednika';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Storage::fake('public');
        $this->setUpLinkFixtures();
        CulturalOrganizerContext::clear();
    }

    public static function openManifestationStatuses(): array
    {
        return [
            'nacrt' => [self::MF_DRAFT],
            'vraćena' => [self::MF_RETURNED],
            'objavljena' => [self::MF_PUBLISHED],
        ];
    }

    public static function lockedManifestationStatuses(): array
    {
        return [
            'na odobrenju' => [self::MF_PENDING],
            'otkazana' => [self::MF_CANCELLED],
            'arhivirana' => [self::MF_ARCHIVED],
        ];
    }

    public static function eventStatuses(): array
    {
        return array_combine(
            CulturalEventEntry::STATUSES,
            array_map(fn (string $s) => [$s], CulturalEventEntry::STATUSES)
        );
    }

    // ---- Dozvoljene radnje ----

    #[DataProvider('openManifestationStatuses')]
    public function test_moderator_links_unlinks_and_moves_own_events(string $status): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA, $status, [$this->event('Sidro 1', $this->orgA, self::PUBLISHED)]);
        $source = $this->manifestation('Izvor', $this->orgA, $status, [$this->event('Sidro 2', $this->orgA, self::PUBLISHED)]);

        $colleague = $this->makeUser();
        $this->grant($colleague, $this->orgA);

        $own = $this->event('Sopstveni', $this->orgA, self::DRAFT, 10, $this->modA);
        $shared = $this->event('Kolegin', $this->orgA, self::PENDING, 10, $colleague);
        $moving = $this->attach($this->event('Urednikov', $this->orgA, self::PUBLISHED), $source);

        $this->act('link', $target, $own)->assertRedirect()->assertSessionHasNoErrors();
        $this->act('link', $target, $shared)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($target->id, $own->fresh()->manifestation_id);
        $this->assertSame($target->id, $shared->fresh()->manifestation_id);

        $this->act('unlink', $target, $own)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($own->fresh()->manifestation_id);

        $this->act('move', $target, $moving)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($target->id, $moving->fresh()->manifestation_id);
        $this->assertSame($status, $target->fresh()->status);
    }

    public function test_moderator_creates_manifestation_with_own_events(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $own = $this->event('Sopstveni', $this->orgA);

        $this->actingAs($this->modA)
            ->post(route('cultural-moderator-manifestations.store'), [
                'naziv' => 'Nova',
                'event_entry_ids' => [$own->id],
                'cover_file' => $this->uploadJpeg(),
            ])
            ->assertRedirect()->assertSessionHasNoErrors();

        $created = CulturalManifestation::query()->where('naziv', 'Nova')->firstOrFail();
        $this->assertSame($created->id, $own->fresh()->manifestation_id);
        $this->assertNotNull($created->cover_media_id);
    }

    // ---- Direktni neovlašćeni zahtjevi ----

    #[DataProvider('eventStatuses')]
    public function test_direct_requests_on_foreign_event_are_forbidden_in_every_status(string $status): void
    {
        $this->useContext($this->modA, $this->orgA);
        $this->assertAllActionsForbidden($this->orgB, $status);
    }

    public function test_direct_requests_on_event_without_organizer_are_forbidden(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $this->assertAllActionsForbidden(null, self::DRAFT);
        $this->assertAllActionsForbidden(null, self::PUBLISHED);
    }

    public function test_move_from_foreign_or_platform_manifestation_is_forbidden(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA);

        foreach ([$this->orgB, null] as $owner) {
            foreach ([self::MF_DRAFT, self::MF_PENDING, self::MF_PUBLISHED, self::MF_CANCELLED] as $status) {
                $source = $this->manifestation('Tuđi izvor', $owner, $status);
                $own = $this->attach($this->event('Sopstveni', $this->orgA), $source);
                $this->assertDenied(fn () => $this->act('move', $target, $own));
            }
        }
    }

    public function test_foreign_and_platform_targets_stay_forbidden(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA);

        foreach ([$this->orgB, null] as $owner) {
            $target = $this->manifestation('Tuđi cilj', $owner);
            foreach ($this->scenario($target, $source, $this->orgA) as $action => $event) {
                $this->assertDenied(fn () => $this->act($action, $target, $event));
            }
        }
    }

    public function test_relinking_already_linked_foreign_event_is_forbidden(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $foreign = $this->event('Tuđi', $this->orgB);
        $target = $this->manifestation('Cilj', $this->orgA, self::MF_DRAFT, [$foreign]);

        $this->assertDenied(fn () => $this->act('link', $target, $foreign));
        $this->assertDenied(fn () => $this->act('move', $target, $foreign));
    }

    public function test_missing_and_foreign_events_get_identical_responses(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA, self::MF_PUBLISHED, [
            $this->event('Sidro', $this->orgA, self::PUBLISHED),
        ], [5, 15]);
        $elsewhere = $this->manifestation('Druga', $this->orgA);

        $candidates = [
            $this->event('Tajni van perioda', $this->orgB, self::DRAFT, 40),
            $this->event('Tajni otkazan', $this->orgB, CulturalEventEntry::STATUS_CANCELLED),
            $this->event('Tajni odbijen', $this->orgB, CulturalEventEntry::STATUS_REJECTED),
            $this->attach($this->event('Tajni drugdje', $this->orgB), $elsewhere),
            $this->attach($this->event('Tajni ovdje', $this->orgB), $target),
        ];

        foreach (self::ACTIONS as $action) {
            $missing = $this->act($action, $target, 999999);
            $missing->assertForbidden();

            foreach ($candidates as $event) {
                $response = $this->act($action, $target, $event);
                $response->assertForbidden()->assertSessionHasNoErrors();
                $this->assertSame($missing->getContent(), $response->getContent());
            }
        }
    }

    public function test_create_with_foreign_event_is_rejected_without_side_effects(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $own = $this->event('Sopstveni', $this->orgA);
        $foreign = $this->event('Tuđi', $this->orgB);
        $orphan = $this->event('Bez organizatora', null);

        foreach ([$foreign->id, $orphan->id, 999999] as $id) {
            foreach ([false, true] as $withCover) {
                $payload = ['naziv' => 'Mješovita', 'event_entry_ids' => [$own->id, $id]];
                if ($withCover) {
                    $payload['cover_file'] = $this->uploadJpeg();
                }
                $this->assertDenied(fn () => $this->actingAs($this->modA)
                    ->post(route('cultural-moderator-manifestations.store'), $payload));
            }
        }
        $this->assertSame(0, CulturalMedia::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_revocation_after_cover_ingest_discards_media(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $own = $this->event('Sopstveni', $this->orgA);
        $ingested = false;
        CulturalMedia::created(function () use (&$ingested): void {
            $ingested = true;
            $this->revoke($this->modA, $this->orgA);
        });

        $this->assertDenied(fn () => $this->actingAs($this->modA)
            ->post(route('cultural-moderator-manifestations.store'), [
                'naziv' => 'Opozvano',
                'event_entry_ids' => [$own->id],
                'cover_file' => $this->uploadJpeg(),
            ]));
        $this->assertTrue($ingested);
    }

    public function test_injected_organizer_does_not_widen_access(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA);

        foreach ($this->scenario($target, $source, $this->orgB) as $action => $event) {
            $this->assertDenied(fn () => $this->act($action, $target, $event, $this->modA, [
                'organizer_id' => $this->orgB->id,
            ]));
        }
    }

    public function test_moderator_schedule_preview_ignores_injected_manifestation(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $foreign = $this->manifestation('Tuđa', $this->orgB, self::MF_PUBLISHED, [
            $this->event('Sidro', $this->orgB, self::PUBLISHED),
        ], [5, 15]);
        $payload = [
            'recurrence_type' => 'daily',
            'start_date' => $this->day(40),
            'count' => 2,
            'cjelodnevno' => true,
            'manifestation_id' => $foreign->id,
        ];

        $this->actingAs($this->modA)
            ->postJson(route('cultural-moderator-events.schedule.preview'), $payload)
            ->assertOk()->assertJsonPath('count', 2);

        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.schedule.preview'), $payload)
            ->assertStatus(422);
    }

    public function test_unauthorized_actors_and_editor_routes_are_blocked(): void
    {
        $target = $this->manifestation('Cilj', $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA);
        $events = $this->scenario($target, $source, $this->orgA);
        $before = $this->snapshot();

        foreach ($events as $action => $event) {
            $this->post($this->url($action, $target), ['event_entry_id' => $event->id])
                ->assertRedirect(route('login'));
        }

        $regular = $this->makeUser();
        foreach ($events as $action => $event) {
            $this->act($action, $target, $event, $regular)->assertForbidden();
            $this->act($action, $target, $event, $this->editor)->assertForbidden();
            $this->actingAs($this->modA)
                ->post(route("cultural-manifestations.events.$action", $target), ['event_entry_id' => $event->id])
                ->assertForbidden();
        }

        $this->useContext($this->modA, $this->orgA);
        $this->orgA->forceFill(['status' => CulturalOrganizer::STATUS_DEACTIVATED])->save();
        foreach ($events as $action => $event) {
            $this->act($action, $target, $event)->assertForbidden();
        }

        $this->orgA->forceFill(['status' => CulturalOrganizer::STATUS_ACTIVE])->save();
        $this->revoke($this->modA, $this->orgA);
        foreach ($events as $action => $event) {
            $this->act($action, $target, $event)->assertForbidden();
        }

        $this->assertSame($before, $this->snapshot());
    }

    // ---- Zaključana izvorna manifestacija ----

    #[DataProvider('lockedManifestationStatuses')]
    public function test_moderator_cannot_move_from_locked_source(string $status): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA);
        $event = $this->event('Zaključani događaj', $this->orgA);
        $source = $this->manifestation('Zaključan izvor', $this->orgA, $status, [$event]);

        $this->actingAs($this->modA)->get($this->editUrl($target))
            ->assertOk()->assertDontSee('Zaključani događaj');

        $before = $this->snapshot();
        $this->act('move', $target, $event)->assertRedirect()->assertSessionHasErrors('domain');
        $this->assertSame($before, $this->snapshot());
        $this->assertSame($source->id, $event->fresh()->manifestation_id);
    }

    // ---- Aktivni organizator ----

    public function test_switching_active_organizer_switches_scope(): void
    {
        $this->grant($this->modA, $this->orgB);
        $targetA = $this->manifestation('Cilj A', $this->orgA);
        $sourceA = $this->manifestation('Izvor A', $this->orgA);
        $targetB = $this->manifestation('Cilj B', $this->orgB);
        $sourceB = $this->manifestation('Izvor B', $this->orgB);
        $eventsA = $this->scenario($targetA, $sourceA, $this->orgA, 'Alfa-dogadjaj');
        $eventsB = $this->scenario($targetB, $sourceB, $this->orgB, 'Beta-dogadjaj');

        $this->useContext($this->modA, $this->orgA);
        $this->actingAs($this->modA)->get($this->editUrl($targetA))
            ->assertOk()->assertSee('Alfa-dogadjaj link')->assertDontSee('Beta-dogadjaj');
        foreach ($eventsB as $action => $event) {
            $this->assertDenied(fn () => $this->act($action, $targetA, $event));
            $this->assertDenied(fn () => $this->act($action, $targetB, $event));
        }

        $this->useContext($this->modA, $this->orgB);
        foreach ($eventsA as $action => $event) {
            $this->assertDenied(fn () => $this->act($action, $targetA, $event));
            $this->assertDenied(fn () => $this->act($action, $targetB, $event));
        }
        $this->actingAs($this->modA)->get($this->editUrl($targetB))
            ->assertOk()->assertSee('Beta-dogadjaj link')->assertDontSee('Alfa-dogadjaj');

        foreach ($eventsB as $action => $event) {
            $this->act($action, $targetB, $event)->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame($targetB->id, $eventsB['move']->fresh()->manifestation_id);
    }

    public function test_missing_invalid_or_revoked_context_is_rejected(): void
    {
        $this->grant($this->modA, $this->orgB);
        $orgC = $this->makeOrganizer('Gama Organizator');
        $target = $this->manifestation('Cilj', $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA);
        $events = $this->scenario($target, $source, $this->orgA);

        foreach ([null, $orgC->id, 999999] as $context) {
            foreach ($events as $action => $event) {
                $this->flushSession();
                if ($context !== null) {
                    $this->withSession([CulturalOrganizerContext::SESSION_KEY => $context]);
                }
                $this->assertDenied(fn () => $this->act($action, $target, $event));
            }
        }

        $this->useContext($this->modA, $this->orgA);
        $this->revoke($this->modA, $this->orgA);
        foreach ($events as $action => $event) {
            $this->assertDenied(fn () => $this->act($action, $target, $event));
        }
    }

    // ---- Prikaz i zaštita podataka ----

    public function test_catalogs_show_only_own_events_and_sources(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA);
        $source = $this->manifestation('Moj izvor', $this->orgA);
        $foreignSource = $this->manifestation('Skriveni tudji izvor', $this->orgB);

        $this->event('Moj slobodni', $this->orgA);
        $this->attach($this->event('Moj prenosivi', $this->orgA), $source);
        $this->event('Tudji slobodni', $this->orgB);
        $this->event('Tudji javni slobodni', $this->orgB, self::PUBLISHED);
        $this->event('Platformski slobodni', null);
        $this->attach($this->event('Tudji vezani', $this->orgB), $source);
        $this->attach($this->event('Moj kod drugih', $this->orgA), $foreignSource);

        $response = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk();
        $response->assertSee('Moj slobodni')->assertSee('Moj prenosivi')->assertSee('Moj izvor');
        foreach (['Tudji', 'Platformski slobodni', 'Moj kod drugih', 'Skriveni tudji izvor', 'Beta Organizator'] as $hidden) {
            $response->assertDontSee($hidden);
        }
    }

    public function test_catalog_limit_applies_after_organizer_filter(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA);
        $rows = [];
        for ($i = 0; $i < 201; $i++) {
            foreach ([null, $source->id] as $manifestationId) {
                $rows[] = [
                    'naslov' => 'AAA tudji '.$i,
                    'status' => self::DRAFT,
                    'organizer_id' => $this->orgB->id,
                    'manifestation_id' => $manifestationId,
                    'created_by' => $this->editor->id,
                    'last_modified_by' => $this->editor->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        DB::table('cultural_event_entries')->insert($rows);
        $this->event('ZZZ moj slobodni', $this->orgA);
        $this->attach($this->event('ZZZ moj vezani', $this->orgA), $source);

        $this->actingAs($this->modA)->get($this->editUrl($target))
            ->assertOk()->assertSee('ZZZ moj slobodni')->assertSee('ZZZ moj vezani')->assertDontSee('AAA tudji');
    }

    public function test_create_page_does_not_load_catalogs(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $this->event('Tudji', $this->orgB);

        $this->actingAs($this->modA)->get(route('cultural-moderator-manifestations.create'))
            ->assertOk()->assertViewMissing('linkableEvents')->assertViewMissing('moveCandidates');
    }

    #[DataProvider('openManifestationStatuses')]
    public function test_linked_foreign_events_are_read_only_or_hidden(string $status): void
    {
        $this->useContext($this->modA, $this->orgA);
        $orgC = $this->makeOrganizer('Skriveni Organizator');
        $target = $this->manifestation('Cilj', $this->orgA, $status);

        $own = $this->attach($this->event('Moj vezani', $this->orgA), $target);
        $public = $this->attach($this->event('Tudji javni', $this->orgB, self::PUBLISHED), $target);
        $cancelled = $this->attach($this->event('Tudji otkazani', $this->orgB, CulturalEventEntry::STATUS_CANCELLED), $target);
        $hidden = [
            $this->attach($this->event('Tajni nacrt', $orgC), $target),
            $this->attach($this->event('Tajni na cekanju', $orgC, self::PENDING), $target),
            $this->attach($this->event('Tajni odbijeni', $orgC, CulturalEventEntry::STATUS_REJECTED), $target),
            $this->attach($this->event('Tajni arhivirani', $orgC, CulturalEventEntry::STATUS_ARCHIVED), $target),
            $this->attach($this->event('Tajni platformski', null), $target),
        ];

        $response = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk();
        $html = $response->getContent();

        $response->assertSee('Moj vezani')->assertSee('Tudji javni')->assertSee('Tudji otkazani')
            ->assertDontSee('Tajni')->assertDontSee('Skriveni Organizator')
            ->assertSee('Ostali povezani događaji kojima upravlja urednik: 5');

        $this->assertStringContainsString('name="event_entry_id" value="'.$own->id.'"', $html);
        foreach ([$public, $cancelled, ...$hidden] as $event) {
            $this->assertStringNotContainsString('name="event_entry_id" value="'.$event->id.'"', $html);
        }
        $this->assertSame(1, substr_count($html, $this->url('unlink', $target)));

        $passed = collect($response->viewData('linkedEvents'))->pluck('id')->sort()->values()->all();
        $this->assertSame([$own->id, $public->id, $cancelled->id], $passed);
        $this->assertFalse($response->viewData('manifestation')->relationLoaded('events'));

        $this->actingAs($this->editor)->get(route('cultural-manifestations.edit', $target))
            ->assertOk()->assertSee('Tajni nacrt')->assertSee('Skriveni Organizator')
            ->assertSee('name="event_entry_id" value="'.$public->id.'"', false)
            ->assertDontSee('Ostali povezani događaji');
    }

    public function test_foreign_non_public_period_conflict_shows_generic_notice(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $foreign = $this->event('Tajni konflikt', $this->orgB, self::DRAFT, 40);
        $target = $this->manifestation('Cilj', $this->orgA, self::MF_DRAFT, [$foreign], [5, 15], $this->modA);
        $foreignDate = now()->addDays(40)->format('d.m.Y');

        $response = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk();
        $response->assertSee(self::EDITOR_NOTICE)->assertDontSee($foreignDate)->assertDontSee('Tajni konflikt');
        $this->assertSame([], $response->viewData('periodConflicts'));

        $this->actingAs($this->modA)->from($this->editUrl($target))
            ->post(route('cultural-moderator-manifestations.submit', $target))
            ->assertSessionHasErrors('domain');
        $message = session('errors')->first('domain');
        $this->assertStringContainsString('van ručno definisanog perioda', $message);
        $this->assertStringNotContainsString($this->day(40), $message);
        $this->assertTrue($target->fresh()->isDraft());

        $own = $this->attach($this->event('Moj konflikt', $this->orgA, self::DRAFT, 50), $target);
        $public = $this->attach($this->event('Javni konflikt', $this->orgB, self::PUBLISHED, 60), $target);

        $response = $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk();
        $response->assertSee(self::EDITOR_NOTICE)->assertDontSee($foreignDate)
            ->assertSee(now()->addDays(50)->format('d.m.Y'))
            ->assertSee(now()->addDays(60)->format('d.m.Y'));
        $this->assertSame(
            [$own->id, $public->id],
            array_column($response->viewData('periodConflicts'), 'event_entry_id')
        );

        $this->actingAs($this->editor)->get(route('cultural-manifestations.edit', $target))
            ->assertOk()->assertSee($foreignDate)->assertDontSee(self::EDITOR_NOTICE);
    }

    public function test_own_conflict_alone_has_no_editor_notice(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA, self::MF_DRAFT, [
            $this->event('Moj', $this->orgA, self::DRAFT, 40),
        ], [5, 15]);

        $this->actingAs($this->modA)->get($this->editUrl($target))
            ->assertOk()->assertSee(now()->addDays(40)->format('d.m.Y'))->assertDontSee(self::EDITOR_NOTICE);
    }

    public function test_existing_mixed_links_survive_moderator_work_and_stay_public(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $foreignPublic = $this->event('Mjesoviti javni', $this->orgB, self::PUBLISHED);
        $foreignDraft = $this->event('Mjesoviti nacrt', $this->orgB);
        $own = $this->event('Moj', $this->orgA);
        $target = $this->manifestation('Mjesovita', $this->orgA, self::MF_DRAFT, [$foreignPublic, $foreignDraft], null, $this->modA);
        $before = [$foreignPublic->fresh()->getAttributes(), $foreignDraft->fresh()->getAttributes()];

        $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk();
        $this->actingAs($this->modA)->put(route('cultural-moderator-manifestations.update', $target), ['naziv' => 'Mjesovita 2'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->act('link', $target, $own)->assertSessionHasNoErrors();
        $this->act('unlink', $target, $own)->assertSessionHasNoErrors();
        $this->actingAs($this->modA)->post(route('cultural-moderator-manifestations.submit', $target))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->modA)->get($this->editUrl($target))->assertOk()->assertDontSee('Mjesoviti nacrt');

        $this->actingAs($this->editor)->post(route('cultural-manifestations.publish', $target))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->isPublished());

        $this->assertSame($before, [$foreignPublic->fresh()->getAttributes(), $foreignDraft->fresh()->getAttributes()]);
        $this->get(route('cultural-calendar.manifestation', $target))
            ->assertOk()->assertSee('Mjesoviti javni')->assertDontSee('Mjesoviti nacrt');
    }

    // ---- Urednik ----

    public function test_editor_and_superadmin_keep_cross_organizer_actions(): void
    {
        foreach ([$this->editor, $this->makeUser('superadmin')] as $actor) {
            $target = $this->manifestation('Cilj', $this->orgA);
            $platform = $this->manifestation('Platforma', null);
            $foreign = $this->event('Tudji', $this->orgB);
            $orphan = $this->event('Bez organizatora', null);

            $call = fn (string $action, CulturalManifestation $m, CulturalEventEntry $e) => $this->actingAs($actor)
                ->post(route("cultural-manifestations.events.$action", $m), ['event_entry_id' => $e->id])
                ->assertRedirect()->assertSessionHasNoErrors();

            $call('link', $target, $foreign);
            $call('link', $target, $orphan);
            $this->assertSame($target->id, $orphan->fresh()->manifestation_id);
            $call('move', $platform, $foreign);
            $this->assertSame($platform->id, $foreign->fresh()->manifestation_id);
            $call('unlink', $platform, $foreign);
            $this->assertNull($foreign->fresh()->manifestation_id);

            $store = $this->actingAs($actor)->post(route('cultural-manifestations.store'), [
                'naziv' => 'Urednička '.$actor->id,
                'organizer_id' => $this->orgA->id,
                'event_entry_ids' => [$foreign->id],
            ]);
            if ($actor->is($this->editor)) {
                $store->assertRedirect()->assertSessionHasNoErrors();
                $this->assertNotNull($foreign->fresh()->manifestation_id);
            } else {
                // Postojeće ograničenje: uredničko kreiranje je samo za kk_admin.
                $store->assertForbidden();
            }
        }
    }

    public function test_editor_keeps_existing_limits_and_source_behavior(): void
    {
        $only = $this->event('Jedini', $this->orgB, self::PUBLISHED);
        $published = $this->manifestation('Objavljena', $this->orgA, self::MF_PUBLISHED, [$only], [5, 15]);
        $outside = $this->event('Van', $this->orgB, self::DRAFT, 40);
        $cancelled = $this->event('Otkazan', $this->orgB, CulturalEventEntry::STATUS_CANCELLED);

        $call = fn (string $action, CulturalManifestation $m, CulturalEventEntry $e) => $this->actingAs($this->editor)
            ->post(route("cultural-manifestations.events.$action", $m), ['event_entry_id' => $e->id]);

        $call('unlink', $published, $only)->assertSessionHasErrors('domain');
        $call('link', $published, $outside)->assertSessionHasErrors('domain');
        $call('link', $published, $cancelled)->assertSessionHasErrors('domain');

        $locked = $this->event('Iz zaključane', $this->orgB);
        $this->manifestation('Zaključana', $this->orgB, self::MF_CANCELLED, [$locked]);
        $call('move', $published, $locked)->assertSessionHasNoErrors();
        $this->assertSame($published->id, $locked->fresh()->manifestation_id);
    }

    public function test_dual_role_account_follows_the_route_used(): void
    {
        $this->grant($this->editor, $this->orgA);
        $this->useContext($this->editor, $this->orgA);
        $target = $this->manifestation('Cilj', $this->orgA);
        $foreign = $this->event('Tudji', $this->orgB);

        $this->assertDenied(fn () => $this->act('link', $target, $foreign, $this->editor));

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.events.link', $target), ['event_entry_id' => $foreign->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($target->id, $foreign->fresh()->manifestation_id);
    }

    // ---- Postojeća pravila za sopstvene događaje ----

    public function test_existing_status_and_period_rules_apply_to_own_events(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $only = $this->event('Jedini', $this->orgA, self::PUBLISHED);
        $published = $this->manifestation('Objavljena', $this->orgA, self::MF_PUBLISHED, [$only], [5, 15]);
        $draft = $this->manifestation('Nacrt', $this->orgA);
        $pending = $this->manifestation('Čeka', $this->orgA, self::MF_PENDING);
        $outside = $this->event('Van', $this->orgA, self::DRAFT, 40);
        $outsideLinked = $this->attach($this->event('Van vezan', $this->orgA, self::DRAFT, 40), $draft);
        $cancelled = $this->event('Otkazan', $this->orgA, CulturalEventEntry::STATUS_CANCELLED);
        $rejected = $this->attach($this->event('Odbijen', $this->orgA, CulturalEventEntry::STATUS_REJECTED), $draft);
        $free = $this->event('Slobodan', $this->orgA);

        $before = $this->snapshot();
        $this->act('link', $published, $outside)->assertSessionHasErrors('domain');
        $this->act('move', $published, $outsideLinked)->assertSessionHasErrors('domain');
        $this->act('link', $draft, $cancelled)->assertSessionHasErrors('domain');
        $this->act('unlink', $draft, $rejected)->assertSessionHasErrors('domain');
        $this->act('unlink', $published, $only)->assertSessionHasErrors('domain');
        $this->act('move', $draft, $only)->assertSessionHasErrors('domain');
        $this->act('link', $published, $outsideLinked)->assertSessionHasErrors('domain');
        $this->act('move', $draft, $free)->assertSessionHasErrors('domain');
        $this->act('move', $draft, $outsideLinked)->assertSessionHasErrors('domain');
        $this->act('unlink', $draft, $free)->assertSessionHasErrors('domain');
        $this->act('link', $pending, $free)->assertForbidden();
        $this->assertSame($before, $this->snapshot());

        $this->act('link', $draft, $outsideLinked)->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_foreign_links_still_count_in_business_rules(): void
    {
        $this->useContext($this->modA, $this->orgA);
        $foreign = $this->event('Tudji', $this->orgB, self::PUBLISHED, 30);
        $own = $this->event('Moj', $this->orgA, self::PUBLISHED, 10);
        $target = $this->manifestation('Cilj', $this->orgA, self::MF_PUBLISHED, [$foreign, $own]);

        $period = app(ManifestationPeriodCalculator::class)->calculate($target);
        $this->assertSame($this->day(30), $period['end']->toDateString());
        $this->actingAs($this->modA)->get($this->editUrl($target))
            ->assertSee(now()->addDays(30)->format('d.m.Y'));

        $this->act('unlink', $target, $own)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($own->fresh()->manifestation_id);
        app(ManifestationLifecycle::class)->assertReadyForPublish($target->fresh());
    }

    // ---- Pomoćne metode ----

    private function assertAllActionsForbidden(?CulturalOrganizer $owner, string $status): void
    {
        $target = $this->manifestation('Cilj', $this->orgA, self::MF_PUBLISHED, [
            $this->event('Sidro', $this->orgA, self::PUBLISHED),
        ]);
        $source = $this->manifestation('Izvor', $this->orgA);

        foreach ($this->scenario($target, $source, $owner, 'Tudji', $status) as $action => $event) {
            $this->assertDenied(fn () => $this->act($action, $target, $event));
        }
    }

    /**
     * @return array<string, CulturalEventEntry>
     */
    private function scenario(
        CulturalManifestation $target,
        CulturalManifestation $source,
        ?CulturalOrganizer $owner,
        string $prefix = 'Događaj',
        string $status = self::DRAFT,
    ): array {
        return [
            'link' => $this->event("$prefix link", $owner, $status),
            'unlink' => $this->attach($this->event("$prefix unlink", $owner, $status), $target),
            'move' => $this->attach($this->event("$prefix move", $owner, $status), $source),
        ];
    }

    private function useContext(User $user, CulturalOrganizer $organizer): void
    {
        $this->actingAs($user)
            ->post(route('cultural-moderator-context.update'), ['organizer_id' => $organizer->id])
            ->assertRedirect();
    }

    private function url(string $action, CulturalManifestation $manifestation): string
    {
        return route("cultural-moderator-manifestations.events.$action", $manifestation);
    }

    private function editUrl(CulturalManifestation $manifestation): string
    {
        return route('cultural-moderator-manifestations.edit', $manifestation);
    }

    private function act(
        string $action,
        CulturalManifestation $manifestation,
        CulturalEventEntry|int $event,
        ?User $user = null,
        array $extra = [],
    ): TestResponse {
        return $this->actingAs($user ?? $this->modA)->post($this->url($action, $manifestation), [
            'event_entry_id' => is_int($event) ? $event : $event->id,
        ] + $extra);
    }

    private function assertDenied(callable $request): void
    {
        $before = $this->snapshot();
        $request()->assertForbidden();
        $this->assertSame($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        $state = [];
        foreach (['cultural_event_entries', 'cultural_manifestations', 'cultural_occurrences', 'cultural_activity_records', (new CulturalMedia)->getTable()] as $table) {
            $state[$table] = json_encode(DB::table($table)->orderBy('id')->get());
        }
        $state['files'] = Storage::disk('public')->allFiles();

        return $state;
    }
}
