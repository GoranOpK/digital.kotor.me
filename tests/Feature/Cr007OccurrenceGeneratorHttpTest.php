<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalMedia;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\TestCase;

class Cr007OccurrenceGeneratorHttpTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regular;

    private CulturalOrganizer $organizer;

    private CulturalCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Storage::fake('public');

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->regular = User::factory()->create([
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
        $this->category = CulturalCategory::create([
            'naziv' => 'Bioskop',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
    }

    public function test_create_pages_show_shared_generator_modal(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Dodaj više termina', false)
            ->assertSee('Raspored održavanja', false)
            ->assertSee('Generiši raspored', false)
            ->assertSee('Pregled pripremljenog rasporeda', false)
            ->assertSee('Potvrdi raspored', false)
            ->assertDontSee('Sačuvaj nacrt bez održavanja', false)
            ->assertSee('Druga lokacija', false)
            ->assertSee('<th>Lokacija</th>', false)
            ->assertDontSee('<th>Ručni naziv</th>', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Vrijeme održavanja (0)', false)
            ->assertSee('Nijesu uneseni termini održavanja', false)
            ->assertSee('data-kk-occ-table hidden', false)
            ->assertSee('Dodaj termin', false)
            ->assertSee('Dodaj više termina', false)
            ->assertSee('kk-occ-btn kk-occ-btn-primary', false)
            ->assertSee('Raspored održavanja', false)
            ->assertSee('Generiši raspored', false)
            ->assertSee('Pregled pripremljenog rasporeda', false)
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Objavi događaj', false)
            ->assertDontSee('Sačuvaj i nastavi', false)
            ->assertSee('Otkaži', false)
            ->assertSee('kk-create-save', false)
            ->assertSee('window.kkApplyConfirmedSchedule', false)
            ->assertSee('Druga lokacija', false)
            ->assertSee('<th scope="col">Datum</th>', false)
            ->assertSee('<th scope="col">Vrijeme</th>', false)
            ->assertSee('<th scope="col">Lokacija</th>', false)
            ->assertSee('<th scope="col">Akcije</th>', false)
            ->assertDontSee('<th>Ručni naziv</th>', false)
            ->assertSee('data-kk-confirmed-schedule', false);
    }

    public function test_moderator_create_preview_confirm_and_store_do_not_write_until_save(): void
    {
        $preview = $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.schedule.preview'), $this->cinema(['count' => 10]))
            ->assertOk()
            ->json();

        $this->assertSame(10, $preview['count']);
        $this->assertSame(0, CulturalOccurrence::query()->count());
        $this->assertSame(0, CulturalEventEntry::query()->count());

        $confirmed = $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.schedule.confirm'), [
                'occurrences' => $preview['rows'],
            ])
            ->assertOk()
            ->json();

        $this->assertSame(10, $confirmed['count']);
        $this->assertSame(0, CulturalEventEntry::query()->count());

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Moderator bioskop',
                'category_id' => $this->category->id,
                'schedule_confirmed' => '1',
                'occurrences' => $confirmed['rows'],
            ], $this->moderator))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Moderator bioskop')->firstOrFail();
        $this->assertSame($this->organizer->id, $entry->organizer_id);
        $this->assertSame(10, $entry->occurrences()->count());
    }

    public function test_editor_create_preview_and_confirm_do_not_write(): void
    {
        $preview = $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.schedule.preview'), $this->cinema(['count' => 3]))
            ->assertOk()
            ->json();

        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.schedule.confirm'), [
                'occurrences' => $preview['rows'],
            ])
            ->assertOk()
            ->assertJsonPath('count', 3);

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_editor_create_store_saves_prepared_rows_and_failed_validation_restores_table(): void
    {
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Urednik tabela',
                'category_id' => $this->category->id,
                'occurrences' => [
                    [
                        'datum' => '2027-08-10',
                        'vrijeme_od' => '18:00',
                        'vrijeme_do' => '20:00',
                        'cjelodnevno' => '0',
                    ],
                    [
                        'datum' => '2027-08-11',
                        'cjelodnevno' => '1',
                    ],
                ],
            ], $this->editor))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Urednik tabela')->firstOrFail();
        $this->assertSame(2, $entry->occurrences()->count());
        $this->assertTrue($entry->isDraft());

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Urednik povrat',
                'organizer_id' => 1,
                'occurrences' => [[
                    'datum' => '2027-08-12',
                    'vrijeme_od' => '19:00',
                    'vrijeme_do' => '21:00',
                    'cjelodnevno' => '0',
                    'location_manual_name' => 'Ljetnja pozornica',
                ]],
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'))
            ->assertSessionHasErrors('organizer_id');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Vrijeme održavanja (1)', false)
            ->assertSee('12.08.2027', false)
            ->assertSee('19:00 – 21:00', false)
            ->assertSee('Ljetnja pozornica', false)
            ->assertSee('name="occurrences[0][datum]"', false)
            ->assertDontSee('data-kk-occ-table hidden', false);
    }

    public function test_invalid_editor_create_with_cover_leaves_no_event_or_media(): void
    {
        $mediaBefore = CulturalMedia::query()->count();

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Sa fotografijom',
                'category_id' => $this->category->id,
                'schedule_confirmed' => '1',
                'cover_file' => $this->uploadJpeg('raspored.jpg'),
                'occurrences' => [[
                    'datum' => '2027-08-10',
                    'vrijeme_od' => '18:00',
                    'vrijeme_do' => '16:00',
                ]],
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'));

        $this->assertSame(0, CulturalEventEntry::query()->where('naslov', 'Sa fotografijom')->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
        $this->assertSame($mediaBefore, CulturalMedia::query()->count());
    }

    public function test_direct_unauthorized_generator_requests_are_rejected(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Urednički nacrt',
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->regular)
            ->postJson(route('cultural-event-entries.schedule.preview'), $this->cinema(['count' => 3]))
            ->assertForbidden();
        $this->actingAs($this->regular)
            ->postJson(route('cultural-event-entries.schedule.confirm'), [
                'occurrences' => [['datum' => '2027-08-10', 'cjelodnevno' => true]],
            ])
            ->assertForbidden();
        $this->actingAs($this->moderator)
            ->postJson(route('cultural-event-entries.occurrences.confirm', $entry), [
                'occurrences' => [['datum' => '2027-08-10', 'cjelodnevno' => true]],
            ])
            ->assertForbidden();
        $this->actingAs($this->regular)
            ->postJson(route('cultural-moderator-events.schedule.preview'), $this->cinema(['count' => 3]))
            ->assertForbidden();

        CulturalModeratorAuthorization::query()
            ->where('user_id', $this->moderator->id)
            ->update([
                'status' => CulturalModeratorAuthorization::STATUS_REMOVED,
                'removed_at' => now(),
            ]);
        $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.schedule.preview'), $this->cinema(['count' => 3]))
            ->assertForbidden();
    }

    public function test_edit_confirm_preserves_existing_and_cancel_equivalent_preview_does_not_write(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Postojeći',
            'category_id' => $this->category->id,
        ]);
        app(\App\Services\CulturalEventDomain\OccurrenceWriter::class)->create($entry, [
            'datum' => '2027-08-01',
            'cjelodnevno' => true,
        ]);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Dodaj više termina', false)
            ->assertSee('Dodaj termin', false);

        $preview = $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.generate', $entry), $this->cinema(['count' => 3]))
            ->assertOk()
            ->json();

        $this->assertSame(1, $entry->occurrences()->count());

        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.confirm', $entry), [
                'occurrences' => $preview['rows'],
            ])
            ->assertOk();

        $this->assertSame(4, $entry->fresh()->occurrences()->count());
        $this->assertTrue($entry->occurrences()->whereDate('datum', '2027-08-01')->exists());
    }

    public function test_moderator_edit_confirm_and_manual_add_remain_available(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Moderator izmjena',
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Dodaj više termina', false)
            ->assertSee('Dodaj termin', false);

        $preview = $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.occurrences.generate', $entry), $this->cinema(['count' => 3]))
            ->assertOk()
            ->json();

        $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.occurrences.confirm', $entry), [
                'occurrences' => $preview['rows'],
            ])
            ->assertOk();

        $this->assertSame(3, $entry->fresh()->occurrences()->count());

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.occurrences.store', $entry), [
                'datum' => '2027-09-01',
                'cjelodnevno' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(4, $entry->fresh()->occurrences()->count());
    }

    public function test_editor_and_moderator_preview_cinema_counts_nine_ten_and_twenty_one(): void
    {
        $editorEntry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Urednik bioskop',
            'category_id' => $this->category->id,
        ]);
        $moderatorEntry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Moderator bioskop',
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);

        foreach ([9, 10, 21] as $count) {
            $editorPreview = $this->actingAs($this->editor)
                ->postJson(route('cultural-event-entries.occurrences.generate', $editorEntry), $this->cinema(['count' => $count]))
                ->assertOk()
                ->json();
            $moderatorPreview = $this->actingAs($this->moderator)
                ->postJson(route('cultural-moderator-events.occurrences.generate', $moderatorEntry), $this->cinema(['count' => $count]))
                ->assertOk()
                ->json();

            $this->assertSame($count, $editorPreview['count']);
            $this->assertCount($count, $editorPreview['rows']);
            $this->assertSame($count, $moderatorPreview['count']);
            $this->assertCount($count, $moderatorPreview['rows']);
        }

        $ten = $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.generate', $editorEntry), $this->cinema(['count' => 10]))
            ->assertOk()
            ->json('rows');
        $this->assertSame('16:00:00', $ten[9]['vrijeme_od']);
        $this->assertNotSame($ten[8]['datum'], $ten[9]['datum']);
        $this->assertSame(0, $editorEntry->occurrences()->count());
        $this->assertSame(0, $moderatorEntry->occurrences()->count());
    }

    public function test_preview_can_be_regenerated_after_discard_without_writing(): void
    {
        $editorEntry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Urednik ponovo',
            'category_id' => $this->category->id,
        ]);
        app(\App\Services\CulturalEventDomain\OccurrenceWriter::class)->create($editorEntry, [
            'datum' => '2027-08-01',
            'cjelodnevno' => true,
        ]);

        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.generate', $editorEntry), $this->cinema(['count' => 3]))
            ->assertOk()
            ->assertJsonPath('count', 3);
        $this->assertSame(1, $editorEntry->occurrences()->count());

        $regenerated = $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.generate', $editorEntry), $this->cinema(['count' => 9]))
            ->assertOk()
            ->json();
        $this->assertSame(9, $regenerated['count']);
        $this->assertCount(9, $regenerated['rows']);
        $this->assertSame(1, $editorEntry->occurrences()->count());

        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.confirm', $editorEntry), [
                'occurrences' => $regenerated['rows'],
            ])
            ->assertOk();
        $this->assertSame(10, $editorEntry->fresh()->occurrences()->count());
        $this->assertTrue($editorEntry->occurrences()->whereDate('datum', '2027-08-01')->exists());

        $moderatorEntry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Moderator ponovo',
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.occurrences.generate', $moderatorEntry), $this->cinema(['count' => 3]))
            ->assertOk()
            ->assertJsonPath('count', 3);
        $this->assertSame(0, $moderatorEntry->occurrences()->count());

        $moderatorRegenerated = $this->actingAs($this->moderator)
            ->postJson(route('cultural-moderator-events.occurrences.generate', $moderatorEntry), $this->cinema(['count' => 10]))
            ->assertOk()
            ->json();
        $this->assertSame(10, $moderatorRegenerated['count']);
        $this->assertCount(10, $moderatorRegenerated['rows']);
        $this->assertSame('16:00:00', $moderatorRegenerated['rows'][9]['vrijeme_od']);
        $this->assertSame(0, $moderatorEntry->occurrences()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function cinema(array $overrides = []): array
    {
        return array_merge([
            'recurrence_type' => 'daily',
            'start_date' => '2027-08-10',
            'count' => 3,
            'slots' => [
                ['vrijeme_od' => '16:00', 'vrijeme_do' => '18:00'],
                ['vrijeme_od' => '18:30', 'vrijeme_do' => '20:30'],
                ['vrijeme_od' => '21:00', 'vrijeme_do' => '23:00'],
            ],
        ], $overrides);
    }

    private function makeOrganizer(): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->moderator->id,
            'proposed_moderator_is_submitter' => false,
            'proposed_naziv' => 'Org CR007',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => 'Org CR007',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
