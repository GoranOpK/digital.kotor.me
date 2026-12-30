<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalLocation;
use App\Models\CulturalOccurrence;
use App\Models\NewsletterPendingPriorityChange;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceLifecycleFingerprint;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr010OccurrencePostponeTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private CulturalCategory $category;

    private EventWriter $eventWriter;

    private EventLifecycle $eventLifecycle;

    private OccurrenceWriter $occurrenceWriter;

    private OccurrenceLifecycle $lifecycle;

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
            'naziv' => 'CR010',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->eventWriter = app(EventWriter::class);
        $this->eventLifecycle = app(EventLifecycle::class);
        $this->occurrenceWriter = app(OccurrenceWriter::class);
        $this->lifecycle = app(OccurrenceLifecycle::class);
    }

    public function test_postpone_without_new_termin_keeps_same_record(): void
    {
        [$entry, $occurrence] = $this->published([
            'datum' => '2027-09-10',
            'vrijeme_od' => '18:00',
            'vrijeme_do' => '20:00',
        ]);
        $id = $occurrence->id;

        $updated = $this->lifecycle->postpone($occurrence, 'Kasni', $this->editor, OccurrenceLifecycleFingerprint::fromOccurrence($occurrence));

        $this->assertSame($id, $updated->id);
        $this->assertSame(CulturalOccurrence::STATUS_POSTPONED, $updated->status);
        $this->assertSame('2027-09-10', $updated->datum->toDateString());
        $this->assertSame('18:00:00', $updated->vrijeme_od);
        $this->assertSame(1, CulturalOccurrence::query()->where('event_entry_id', $entry->id)->count());
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $entry->fresh()->status);
        $this->assertSame(1, $this->activityCount(CulturalActivityCatalog::EV_11, $id));
        $this->assertSame(0, $this->activityCount(CulturalActivityCatalog::EV_13, $id));
        $this->assertSame(1, (int) $updated->lifecycle_version);
        $this->assertSame(NewsletterPendingPriorityChange::KIND_POSTPONED, NewsletterPendingPriorityChange::query()->sole()->change_kind);
    }

    public function test_postpone_with_new_termin_updates_same_record_and_ends_planned(): void
    {
        $old = CulturalLocation::create(['naziv' => 'Stara sala', 'status' => CulturalLocation::STATUS_ACTIVE]);
        $new = CulturalLocation::create(['naziv' => 'Nova sala', 'status' => CulturalLocation::STATUS_ACTIVE]);
        [$entry, $occurrence] = $this->published([
            'datum' => '2027-09-10',
            'vrijeme_od' => '18:00',
            'vrijeme_do' => '20:00',
            'location_id' => $old->id,
        ]);
        $id = $occurrence->id;

        $updated = $this->lifecycle->postponeWithNewTermin(
            $occurrence,
            [
                'datum' => '2027-10-01',
                'vrijeme_od' => '19:00',
                'vrijeme_do' => '21:00',
                'cjelodnevno' => false,
                'location_id' => $new->id,
            ],
            'Pomjereno',
            $this->editor,
            OccurrenceLifecycleFingerprint::fromOccurrence($occurrence)
        );

        $this->assertSame($id, $updated->id);
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $updated->status);
        $this->assertSame('2027-10-01', $updated->datum->toDateString());
        $this->assertSame($new->id, $updated->location_id);
        $this->assertSame('Pomjereno', $updated->postponement_reason);
        $this->assertSame(1, CulturalOccurrence::query()->where('event_entry_id', $entry->id)->count());
        $this->assertSame(1, $this->activityCount(CulturalActivityCatalog::EV_11, $id));
        $this->assertSame(1, $this->activityCount(CulturalActivityCatalog::EV_13, $id));
        $this->assertSame(1, $this->activityCount(CulturalActivityCatalog::EV_14, $id));
        $this->assertSame(1, (int) $updated->lifecycle_version);
        $pending = NewsletterPendingPriorityChange::query()->where('status', 'pending')->sole();
        $this->assertSame(NewsletterPendingPriorityChange::KIND_DATETIME_CHANGED, $pending->change_kind);
        $this->assertSame(1, NewsletterPendingPriorityChange::query()->where('status', 'superseded')->count());
    }

    public function test_location_only_change_records_location_newsletter_and_ev14(): void
    {
        $old = CulturalLocation::create(['naziv' => 'Trg', 'status' => CulturalLocation::STATUS_ACTIVE]);
        $new = CulturalLocation::create(['naziv' => 'Sala', 'status' => CulturalLocation::STATUS_ACTIVE]);
        [, $occurrence] = $this->published([
            'datum' => '2027-09-10',
            'cjelodnevno' => true,
            'location_id' => $old->id,
        ]);
        $this->lifecycle->postpone($occurrence, null, $this->editor);

        $updated = $this->lifecycle->resumeWithNewTermin(
            $occurrence->fresh(),
            [
                'datum' => '2027-09-10',
                'cjelodnevno' => true,
                'location_id' => $new->id,
            ],
            $this->editor,
            OccurrenceLifecycleFingerprint::fromOccurrence($occurrence->fresh())
        );

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $updated->status);
        $this->assertSame($new->id, $updated->location_id);
        $this->assertSame(2, (int) $updated->lifecycle_version);
        $this->assertSame(1, $this->activityCount(CulturalActivityCatalog::EV_14, $updated->id));
        $pending = NewsletterPendingPriorityChange::query()->where('status', 'pending')->sole();
        $this->assertSame(NewsletterPendingPriorityChange::KIND_LOCATION_CHANGED, $pending->change_kind);
    }

    public function test_resume_without_datetime_or_location_change_does_not_claim_datetime_changed(): void
    {
        [, $occurrence] = $this->published([
            'datum' => '2027-09-10',
            'cjelodnevno' => true,
        ]);
        $this->lifecycle->postpone($occurrence, null, $this->editor);

        $this->lifecycle->resumeWithNewTermin(
            $occurrence->fresh(),
            [
                'datum' => '2027-09-10',
                'cjelodnevno' => true,
            ],
            $this->editor,
            OccurrenceLifecycleFingerprint::fromOccurrence($occurrence->fresh())
        );

        $this->assertSame(0, NewsletterPendingPriorityChange::query()->where('status', 'pending')->count());
        $this->assertSame(0, NewsletterPendingPriorityChange::query()->where('change_kind', NewsletterPendingPriorityChange::KIND_DATETIME_CHANGED)->count());
        $this->assertSame(0, $this->activityCount(CulturalActivityCatalog::EV_14, $occurrence->id));
    }

    public function test_failed_new_termin_rolls_back_combined_action(): void
    {
        [$entry, $occurrence] = $this->published([
            'datum' => '2027-08-10',
            'vrijeme_od' => '18:00',
            'vrijeme_do' => '20:00',
        ]);
        $id = $occurrence->id;

        try {
            $this->lifecycle->postponeWithNewTermin(
                $occurrence,
                [
                    'datum' => '2027-08-10',
                    'vrijeme_od' => '20:00',
                    'vrijeme_do' => '18:00',
                    'cjelodnevno' => false,
                ],
                'Van perioda',
                $this->editor,
                OccurrenceLifecycleFingerprint::fromOccurrence($occurrence)
            );
            $this->fail('Expected CR-005 rejection');
        } catch (CulturalEventDomainException $e) {
            $this->assertNotSame('', $e->getMessage());
        }

        $fresh = $occurrence->fresh();
        $this->assertSame($id, $fresh->id);
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $fresh->status);
        $this->assertSame('2027-08-10', $fresh->datum->toDateString());
        $this->assertSame('18:00:00', $fresh->vrijeme_od);
        $this->assertNull($fresh->postponement_reason);
        $this->assertSame(0, (int) $fresh->lifecycle_version);
        $this->assertSame(0, NewsletterPendingPriorityChange::query()->count());
        $this->assertSame(0, $this->activityCount(CulturalActivityCatalog::EV_11, $id));
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $entry->fresh()->status);
    }

    public function test_stale_fingerprint_is_rejected(): void
    {
        [, $occurrence] = $this->published(['datum' => '2027-09-10', 'cjelodnevno' => true]);
        $expected = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        $expected['datum'] = '2027-09-11';

        $this->expectException(CulturalEventDomainException::class);
        $this->lifecycle->postpone($occurrence, null, $this->editor, $expected);
    }

    public function test_stale_lifecycle_version_is_rejected(): void
    {
        [, $occurrence] = $this->published(['datum' => '2027-09-10', 'cjelodnevno' => true]);
        $expected = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        $this->lifecycle->postpone($occurrence, null, $this->editor, $expected);

        try {
            $this->lifecycle->postpone($occurrence->fresh(), null, $this->editor, $expected);
            $this->fail('Expected stale lifecycle version rejection');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceLifecycleFingerprint::STALE_MESSAGE, $e->getMessage());
        }

        $fresh = $occurrence->fresh();
        $this->assertSame(CulturalOccurrence::STATUS_POSTPONED, $fresh->status);
        $this->assertSame(1, (int) $fresh->lifecycle_version);
        $this->assertSame(1, $this->activityCount(CulturalActivityCatalog::EV_11, $occurrence->id));
    }

    public function test_cancel_increments_lifecycle_version(): void
    {
        [, $occurrence] = $this->published(['datum' => '2027-09-10', 'cjelodnevno' => true]);

        $updated = $this->lifecycle->cancel($occurrence, 'Otkazano', $this->editor);

        $this->assertSame(CulturalOccurrence::STATUS_CANCELLED, $updated->status);
        $this->assertSame(1, (int) $updated->lifecycle_version);
    }

    public function test_public_calendar_shows_new_termin_after_combined_action(): void
    {
        [$entry, $occurrence] = $this->published([
            'datum' => now()->addDays(8)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $newDate = now()->addDays(18)->toDateString();

        $this->lifecycle->postponeWithNewTermin(
            $occurrence,
            ['datum' => $newDate, 'cjelodnevno' => true],
            null,
            $this->editor,
            OccurrenceLifecycleFingerprint::fromOccurrence($occurrence)
        );

        $visitor = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);

        $this->actingAs($visitor)
            ->get(route('cultural-calendar.show', $entry))
            ->assertOk()
            ->assertSee($occurrence->fresh()->datum->format('d.m.Y'), false);
        $this->actingAs($visitor)
            ->get(route('cultural-calendar.day', $newDate))
            ->assertOk()
            ->assertSee($entry->naslov, false);
    }

    /**
     * @param  array<string, mixed>  $occurrenceData
     * @return array{0: CulturalEventEntry, 1: CulturalOccurrence}
     */
    private function published(array $occurrenceData): array
    {
        $entry = $this->eventWriter->createDraft($this->editor, [
            'naslov' => 'CR010 događaj',
            'category_id' => $this->category->id,
        ]);
        $occurrence = $this->occurrenceWriter->create($entry, $occurrenceData);
        $this->eventLifecycle->publishDirectly($entry->fresh(), $this->editor);

        return [$entry->fresh(['occurrences']), $occurrence->fresh()];
    }

    private function activityCount(string $catalogId, int $occurrenceId): int
    {
        $type = match ($catalogId) {
            CulturalActivityCatalog::EV_11 => 'occ.postpone',
            CulturalActivityCatalog::EV_13 => 'occ.reschedule',
            CulturalActivityCatalog::EV_14 => 'occ.location_change',
            default => '',
        };

        return (int) DB::table('cultural_activity_records')
            ->where('event_type', $type)
            ->where('target_id', $occurrenceId)
            ->count();
    }
}
