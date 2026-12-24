<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr007OccurrenceGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private OccurrenceGenerator $generator;

    private EventWriter $eventWriter;

    private CulturalCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'Bioskop',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->generator = app(OccurrenceGenerator::class);
        $this->eventWriter = app(EventWriter::class);
    }

    public function test_cinema_count_rule_for_daily_weekly_and_monthly(): void
    {
        foreach (['daily', 'weekly', 'monthly'] as $type) {
            $three = $this->generator->preview($this->cinema(['recurrence_type' => $type, 'count' => 3]));
            $nine = $this->generator->preview($this->cinema(['recurrence_type' => $type, 'count' => 9]));
            $ten = $this->generator->preview($this->cinema(['recurrence_type' => $type, 'count' => 10]));
            $twentyOne = $this->generator->preview($this->cinema(['recurrence_type' => $type, 'count' => 21]));

            $this->assertCount(3, $three);
            $this->assertCount(9, $nine);
            $this->assertCount(10, $ten);
            $this->assertCount(21, $twentyOne);
            $this->assertSame('16:00:00', $ten[9]['vrijeme_od']);
            $this->assertSame('18:00:00', $ten[9]['vrijeme_do']);
            $this->assertNotSame($ten[8]['datum'], $ten[9]['datum']);
            $this->assertSame($three[0]['datum'], $three[2]['datum']);
            $this->assertCount(1, array_unique(array_column($three, 'datum')));
            $this->assertCount(3, array_unique(array_column($nine, 'datum')));
            $this->assertCount(4, array_unique(array_column($ten, 'datum')));
            $this->assertCount(7, array_unique(array_column($twentyOne, 'datum')));
        }

        $monthlyTen = $this->generator->preview($this->cinema(['recurrence_type' => 'monthly', 'count' => 10]));
        $this->assertSame('2026-11-10', $monthlyTen[9]['datum']);

        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_count_100_and_101_and_end_date_does_not_truncate(): void
    {
        $hundred = $this->generator->preview($this->cinema(['count' => 100]));
        $this->assertCount(100, $hundred);
        $this->assertSame('16:00:00', $hundred[99]['vrijeme_od']);
        $this->assertCount(34, array_unique(array_column($hundred, 'datum')));

        try {
            $this->generator->preview($this->cinema(['count' => 101]));
            $this->fail('Expected 101 reject');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('1 i 100', $e->getMessage());
        }

        try {
            $this->generator->preview($this->cinema([
                'count' => null,
                'end_date' => '2026-09-20',
            ]));
            $this->fail('Expected end-date overflow reject');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('najviše 100', $e->getMessage());
        }
    }

    public function test_preview_does_not_write_and_confirm_preserves_existing_rows(): void
    {
        $entry = $this->draft();
        app(\App\Services\CulturalEventDomain\OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-08-01',
            'cjelodnevno' => true,
        ]);

        $rows = $this->generator->preview($this->cinema(['count' => 3]), $entry);
        $this->assertCount(3, $rows);
        $this->assertSame(1, $entry->occurrences()->count());

        $created = $this->generator->confirm($entry, $rows);
        $this->assertCount(3, $created);
        $this->assertSame(4, $entry->fresh()->occurrences()->count());
    }

    public function test_duplicate_inside_preview_and_against_saved_row_rejects_whole_set(): void
    {
        $entry = $this->draft();
        $rows = $this->generator->preview($this->cinema(['count' => 3]));
        $this->generator->confirm($entry, $rows);

        try {
            $this->generator->preview($this->cinema(['count' => 3]), $entry->fresh());
            $this->fail('Expected duplicate reject');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('identično postojeće', $e->getMessage());
        }

        $this->assertSame(3, $entry->fresh()->occurrences()->count());
    }

    public function test_editor_create_saves_confirmed_schedule_in_one_transaction(): void
    {
        $rows = $this->generator->preview($this->cinema(['count' => 3]));

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Bioskop nacrt',
                'category_id' => $this->category->id,
                'schedule_confirmed' => '1',
                'occurrences' => $rows,
            ], $this->editor))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Bioskop nacrt')->firstOrFail();
        $this->assertSame(3, $entry->occurrences()->count());
    }

    public function test_editor_create_without_schedule_keeps_existing_flow(): void
    {
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Bez rasporeda',
                'category_id' => $this->category->id,
            ], $this->editor))
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Bez rasporeda')->firstOrFail();
        $this->assertSame(0, $entry->occurrences()->count());
    }

    public function test_invalid_confirmed_row_does_not_leave_editor_event(): void
    {
        $before = CulturalEventEntry::query()->count();

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Neispravan raspored',
                'category_id' => $this->category->id,
                'schedule_confirmed' => '1',
                'occurrences' => [[
                    'datum' => '2026-08-10',
                    'vrijeme_od' => '18:00',
                    'vrijeme_do' => '16:00',
                ]],
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'));

        $this->assertSame($before, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalEventEntry::query()->where('naslov', 'Neispravan raspored')->count());
    }

    public function test_regular_user_cannot_preview_editor_create_schedule(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);

        $this->actingAs($user)
            ->postJson(route('cultural-event-entries.schedule.preview'), $this->cinema(['count' => 3]))
            ->assertForbidden();
    }

    public function test_one_day_all_day_date_without_time_and_locations(): void
    {
        $oneDay = $this->generator->preview($this->cinema([
            'count' => null,
            'end_date' => '2026-08-10',
        ]));
        $this->assertCount(3, $oneDay);
        $this->assertSame(['2026-08-10', '2026-08-10', '2026-08-10'], array_column($oneDay, 'datum'));

        $allDay = $this->generator->preview([
            'recurrence_type' => 'daily',
            'start_date' => '2026-08-10',
            'count' => 2,
            'slots' => [['cjelodnevno' => true]],
        ]);
        $this->assertTrue($allDay[0]['cjelodnevno']);
        $this->assertNull($allDay[0]['vrijeme_od']);

        $dateOnly = $this->generator->preview([
            'recurrence_type' => 'weekly',
            'start_date' => '2026-08-10',
            'count' => 2,
            'slots' => [['cjelodnevno' => false]],
        ]);
        $this->assertNull($dateOnly[0]['vrijeme_od']);
        $this->assertNull($dateOnly[0]['vrijeme_do']);

        $location = \App\Models\CulturalLocation::create([
            'naziv' => 'Bioskop dvorana',
            'status' => \App\Models\CulturalLocation::STATUS_ACTIVE,
        ]);
        $located = $this->generator->preview($this->cinema([
            'count' => 3,
            'slots' => [
                ['vrijeme_od' => '16:00', 'vrijeme_do' => '18:00', 'location_id' => $location->id],
                ['vrijeme_od' => '18:30', 'vrijeme_do' => '20:30', 'location_manual_name' => 'Ljetnja pozornica'],
                ['vrijeme_od' => '21:00', 'vrijeme_do' => '23:00', 'location_id' => $location->id],
            ],
        ]));
        $this->assertSame($location->id, $located[0]['location_id']);
        $this->assertSame('Ljetnja pozornica', $located[1]['location_manual_name']);
        $this->assertSame($location->id, $located[2]['location_id']);
    }

    public function test_preview_row_edits_are_revalidated_on_confirm(): void
    {
        $entry = $this->draft();
        $rows = $this->generator->preview($this->cinema(['count' => 3]), $entry);
        $rows[1]['vrijeme_od'] = '19:00';
        $rows[1]['vrijeme_do'] = '20:00';
        array_pop($rows);
        $rows[] = [
            'datum' => '2026-08-20',
            'vrijeme_od' => '10:00',
            'vrijeme_do' => '11:00',
            'cjelodnevno' => false,
            'location_id' => null,
            'location_manual_name' => null,
        ];

        $created = $this->generator->confirm($entry, $rows);
        $this->assertCount(3, $created);
        $this->assertSame('19:00:00', $created[1]->vrijeme_od);
        $this->assertSame('2026-08-20', $created[2]->datum->toDateString());

        $tooMany = $this->generator->preview($this->cinema(['count' => 100]));
        $tooMany[] = $tooMany[0];
        $tooMany[100]['datum'] = '2027-01-01';
        try {
            $this->generator->confirm($this->draft(), $tooMany);
            $this->fail('Expected 101 prepared rows reject');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('najviše 100', $e->getMessage());
        }
    }

    public function test_duplicate_inside_prepared_set_rejects_whole_confirm(): void
    {
        $entry = $this->draft();
        $rows = $this->generator->preview($this->cinema(['count' => 3]));
        $rows[] = $rows[0];

        try {
            $this->generator->confirm($entry, $rows);
            $this->fail('Expected in-batch duplicate reject');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('identična', $e->getMessage());
        }

        $this->assertSame(0, $entry->occurrences()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function cinema(array $overrides = []): array
    {
        return array_merge([
            'recurrence_type' => 'daily',
            'start_date' => '2026-08-10',
            'count' => 3,
            'end_date' => null,
            'slots' => [
                ['vrijeme_od' => '16:00', 'vrijeme_do' => '18:00', 'cjelodnevno' => false],
                ['vrijeme_od' => '18:30', 'vrijeme_do' => '20:30', 'cjelodnevno' => false],
                ['vrijeme_od' => '21:00', 'vrijeme_do' => '23:00', 'cjelodnevno' => false],
            ],
        ], $overrides);
    }

    private function draft(): CulturalEventEntry
    {
        return $this->eventWriter->createDraft($this->editor, [
            'naslov' => 'CR007',
            'category_id' => $this->category->id,
        ]);
    }
}
