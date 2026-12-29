<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalLocation;
use App\Models\CulturalMedia;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\TestCase;

class Cr006ModeratorEventOccurrenceFormTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00:00', config('app.timezone')));
        Storage::fake('public');

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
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
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_create_form_shows_event_and_occurrence_fields_and_calendar_prefill(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create', ['datum' => '2026-12-20']))
            ->assertOk()
            ->assertSee('name="naslov"', false)
            ->assertSee('Vrijeme održavanja (0)', false)
            ->assertDontSee('Termini održavanja (0)', false)
            ->assertSee('Nijesu uneseni termini održavanja', false)
            ->assertSee('data-kk-occ-table hidden', false)
            ->assertSee('data-kk-prefill-datum="2026-12-20"', false)
            ->assertSee('data-kk-gen-start data-kk-expiry-date value="2026-12-20"', false)
            ->assertSee('Sačuvaj nacrt', false)
            ->assertDontSee('Sačuvaj nacrt bez održavanja', false)
            ->assertSee('Dodaj termin', false)
            ->assertSee('Dodaj više termina', false)
            ->assertSee('Raspored održavanja', false)
            ->assertDontSee('name="occurrences[0][datum]"', false);

        $createHtml = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->getContent();
        $formStart = strpos($createHtml, 'id="moderator-event-create-form"');
        $formEnd = strpos($createHtml, '</form>', $formStart);
        $dialogPos = strpos($createHtml, 'id="kk-occ-create-dialog"');
        $this->assertNotFalse($formStart);
        $this->assertNotFalse($formEnd);
        $this->assertNotFalse($dialogPos);
        $this->assertGreaterThan($formEnd, $dialogPos);
        $submitPos = strpos($createHtml, 'Sačuvaj nacrt');
        $this->assertNotFalse($submitPos);
        $this->assertLessThan($formEnd, $submitPos);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create', ['datum' => '2020-01-01']))
            ->assertOk()
            ->assertDontSee('value="2020-01-01"', false);

        $editorForm = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create', ['datum' => '2026-12-20']))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('Sačuvaj nacrt bez održavanja', $editorForm);
        $this->assertStringNotContainsString('occurrences[0][datum]', $editorForm);
        $this->assertStringContainsString('name="prefill_datum" value="2026-12-20"', $editorForm);

        $editorManifestation = $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.create', ['datum' => '2026-12-20']))
            ->assertOk()
            ->getContent();
        $this->assertSame(2, substr_count($editorManifestation, 'value="2026-12-20"'));
    }

    public function test_normal_save_creates_multiple_occurrences_and_changed_date(): void
    {
        $location = CulturalLocation::create([
            'naziv' => 'Kino',
            'status' => CulturalLocation::STATUS_ACTIVE,
        ]);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Dva termina',
                'occurrences' => [
                    [
                        'datum' => '2026-12-22',
                        'vrijeme_od' => '19:00',
                        'location_id' => $location->id,
                    ],
                    [
                        'datum' => '',
                    ],
                    [
                        'datum' => '2026-12-23',
                        'cjelodnevno' => '1',
                        'location_manual_name' => 'Trg',
                    ],
                ],
            ], $this->moderator))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Dva termina')->firstOrFail();
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $entry->status);
        $this->assertSame($this->organizer->id, $entry->organizer_id);
        $this->assertSame(2, $entry->occurrences()->count());
        $this->assertTrue($entry->occurrences()->whereDate('datum', '2026-12-22')->exists());
        $this->assertTrue($entry->occurrences()->whereDate('datum', '2026-12-23')->where('cjelodnevno', true)->exists());
    }

    public function test_save_without_added_occurrences_keeps_draft_and_cover(): void
    {
        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Samo nacrt',
                'cover_file' => $this->uploadJpeg('naslovna.jpg'),
            ], $this->moderator))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Samo nacrt')->firstOrFail();
        $this->assertSame(0, $entry->occurrences()->count());
        $this->assertNotNull($entry->cover_media_id);
        $media = CulturalMedia::query()->findOrFail($entry->cover_media_id);
        Storage::disk('public')->assertExists($media->storage_path);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.submit', $entry))
            ->assertSessionHasErrors('domain');
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $entry->fresh()->status);
    }

    public function test_partial_occurrence_is_rejected_by_existing_validation(): void
    {
        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Neispravan termin',
                'occurrences' => [
                    ['vrijeme_od' => '18:00'],
                ],
            ], $this->moderator))
            ->assertRedirect(route('cultural-moderator-events.create'))
            ->assertSessionHasErrors('occurrences.0.datum');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalMedia::query()->count());

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Vrijeme održavanja (1)', false)
            ->assertSee('name="occurrences[0][vrijeme_od]" value="18:00"', false)
            ->assertDontSee('data-kk-occ-table hidden', false)
            ->assertSee('data-kk-occ-empty hidden', false);
    }

    public function test_failed_occurrence_after_cover_ingest_removes_event_media_and_file(): void
    {
        CulturalOccurrence::creating(function (): void {
            throw new CulturalEventDomainException('Prisiljen pad upisa održavanja.');
        });

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Pad poslije fotografije',
                'cover_file' => $this->uploadJpeg('pad.jpg'),
                'occurrences' => [
                    ['datum' => '2026-12-20'],
                ],
            ], $this->moderator))
            ->assertRedirect(route('cultural-moderator-events.create'))
            ->assertSessionHasErrors('domain');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
        $this->assertSame(0, CulturalMedia::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_submit_still_requires_an_occurrence(): void
    {
        $category = CulturalCategory::create([
            'naziv' => 'Koncerti',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Prazan nacrt',
                'category_id' => $category->id,
            ], $this->moderator))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Prazan nacrt')->firstOrFail();

        try {
            app(EventLifecycle::class)->assertReadyForPublishGate($entry->fresh());
            $this->fail('Kapija slanja je propustila nacrt bez održavanja.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame('Za slanje/objavu je potrebno najmanje jedno Održavanje.', $e->getMessage());
        }
    }

    private function makeOrganizer(): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->moderator->id,
            'proposed_moderator_is_submitter' => false,
            'proposed_naziv' => 'CR-006 organizator',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => 'CR-006 organizator',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
