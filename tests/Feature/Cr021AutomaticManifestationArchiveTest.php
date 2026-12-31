<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalCalendar\CulturalPublicManifestationQuery;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationPeriodCalculator;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CulturalEventSubmitActor;
use Tests\TestCase;

class Cr021AutomaticManifestationArchiveTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private ManifestationWriter $manifestationWriter;

    private ManifestationLifecycle $manifestationLifecycle;

    private EventWriter $eventWriter;

    private EventLifecycle $eventLifecycle;

    private OccurrenceWriter $occurrenceWriter;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.timezone' => 'Europe/Belgrade']);
        $this->seed(RoleSeeder::class);
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->manifestationWriter = app(ManifestationWriter::class);
        $this->manifestationLifecycle = app(ManifestationLifecycle::class);
        $this->eventWriter = app(EventWriter::class);
        $this->eventLifecycle = app(EventLifecycle::class);
        $this->occurrenceWriter = app(OccurrenceWriter::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_full_command_archives_manifestation_after_last_event_archives(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-08 10:00:00', 'Europe/Belgrade'));
        $event = $this->publishedEvent('2026-03-07', 'Zavrseni');
        $manifestation = $this->publishManifestation($event, 'MF poslije dogadjaja');

        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();

        $this->assertSame(CulturalEventEntry::STATUS_ARCHIVED, $event->fresh()->status);
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $event->fresh()->archived_from_status);
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);

        $archivedAt = $manifestation->fresh()->archived_at;
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);
        $this->assertEquals($archivedAt, $manifestation->fresh()->archived_at);
    }

    public function test_occurrence_without_end_time_lasts_until_end_of_day(): void
    {
        $event = $this->publishedTimedEvent('2026-04-10', '12:00:00', null, 'Bez kraja');
        $manifestation = $this->publishManifestation($event, 'MF bez kraja');

        Carbon::setTestNow(Carbon::parse('2026-04-10 13:30:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $event->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-04-11 00:00:01', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);
    }

    public function test_period_end_is_latest_actual_end_not_last_start(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-20 10:00:00', 'Europe/Belgrade'));
        $event = $this->draftEvent('Preklapanje');
        $this->occurrenceWriter->create($event, [
            'datum' => '2026-05-01',
            'vrijeme_od' => '10:00:00',
            'vrijeme_do' => '22:00:00',
            'cjelodnevno' => false,
        ]);
        $this->occurrenceWriter->create($event->fresh(), [
            'datum' => '2026-05-01',
            'vrijeme_od' => '12:00:00',
            'vrijeme_do' => '13:00:00',
            'cjelodnevno' => false,
        ]);
        $this->eventLifecycle->publishDirectly($event->fresh(), $this->editor);
        $manifestation = $this->publishManifestation($event->fresh(), 'MF preklapanje');

        $period = app(ManifestationPeriodCalculator::class)->calculate($manifestation->fresh());
        $this->assertSame('2026-05-01 22:00:00', $period['end']->format('Y-m-d H:i:s'));

        Carbon::setTestNow(Carbon::parse('2026-05-01 13:30:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);
    }

    public function test_finished_events_remain_in_public_program_and_period(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-04 12:00:00', 'Europe/Belgrade'));
        $first = $this->publishedEvent('2026-03-03', 'Prvi dan');
        $second = $this->publishedEvent('2026-03-05', 'Drugi dan');
        $third = $this->publishedEvent('2026-03-07', 'Treci dan');
        $manifestation = $this->manifestationLifecycle->publishDirectly(
            $this->manifestationWriter->createDraft($this->editor, [
                'naziv' => 'MF tri dana',
                'event_entry_ids' => [$first->id, $second->id, $third->id],
            ]),
            $this->editor
        );

        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalEventEntry::STATUS_ARCHIVED, $first->fresh()->status);
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);

        $period = app(ManifestationPeriodCalculator::class)->calculate($manifestation->fresh());
        $this->assertSame('2026-03-03', $period['start']->toDateString());
        $this->assertSame('2026-03-07', $period['end']->toDateString());

        $this->get(route('cultural-calendar.manifestation', $manifestation))
            ->assertOk()
            ->assertSee('Prvi dan', false)
            ->assertSee('Završeno', false)
            ->assertSee('Drugi dan', false);
    }

    public function test_postponed_occurrence_holds_archive_without_entering_period(): void
    {
        $event = $this->publishedEvent('2026-06-01', 'Odgodjen');
        $manifestation = $this->publishManifestation($event, 'MF odgoda');
        app(OccurrenceLifecycle::class)->postpone($event->occurrences()->firstOrFail());

        Carbon::setTestNow(Carbon::parse('2026-06-03 12:00:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();

        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);
        $this->assertNull(app(ManifestationPeriodCalculator::class)->calculate($manifestation->fresh()));

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.edit', $manifestation))
            ->assertOk()
            ->assertSee('Arhiviranje čeka dok se odgođeni termin ponovo ne zakaže ili otkaže.', false);

        $this->get(route('cultural-calendar.manifestation', $manifestation))
            ->assertOk()
            ->assertDontSee('Arhiviranje čeka', false)
            ->assertDontSee('odgođeni termin', false);
    }

    public function test_pending_event_holds_archive_without_extending_public_period(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-01 09:00:00', 'Europe/Belgrade'));
        $published = $this->publishedEvent('2026-07-02', 'Javni');
        $pending = $this->pendingEvent('2026-07-20', 'Tajni na odobrenju');
        $manifestation = $this->manifestationLifecycle->publishDirectly(
            $this->manifestationWriter->createDraft($this->editor, [
                'naziv' => 'MF cekanje',
                'event_entry_ids' => [$published->id, $pending->id],
            ]),
            $this->editor
        );

        Carbon::setTestNow(Carbon::parse('2026-07-03 12:00:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();

        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);
        $period = app(ManifestationPeriodCalculator::class)->calculate($manifestation->fresh());
        $this->assertSame('2026-07-02', $period['end']->toDateString());

        $homepage = app(CulturalPublicManifestationQuery::class)->homepageCurrentAndUpcoming();
        $this->assertFalse($homepage->contains(fn (CulturalManifestation $row): bool => (int) $row->id === (int) $manifestation->id));

        $this->get(route('cultural-calendar.manifestation', $manifestation))
            ->assertOk()
            ->assertDontSee('Tajni na odobrenju', false)
            ->assertDontSee('2026-07-20', false)
            ->assertDontSee('20.07.2026', false)
            ->assertDontSee('na odobrenju', false)
            ->assertDontSee('Arhiviranje čeka', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.edit', $manifestation))
            ->assertOk()
            ->assertSee('Arhiviranje čeka odluku o događaju na odobrenju.', false);
    }

    public function test_draft_and_rejected_events_do_not_hold_archive(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-20 10:00:00', 'Europe/Belgrade'));
        $published = $this->publishedEvent('2026-08-01', 'Javni avgust');
        $draft = $this->draftEvent('Nacrt avgust');
        $this->occurrenceWriter->create($draft, ['datum' => '2026-08-20', 'cjelodnevno' => true]);
        $manifestation = $this->manifestationLifecycle->publishDirectly(
            $this->manifestationWriter->createDraft($this->editor, [
                'naziv' => 'MF nacrt',
                'event_entry_ids' => [$published->id, $draft->id],
            ]),
            $this->editor
        );

        Carbon::setTestNow(Carbon::parse('2026-08-02 12:00:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);
        $this->assertSame($manifestation->id, $draft->fresh()->manifestation_id);
    }

    public function test_fully_cancelled_program_waits_until_end_of_last_day_without_cancelling_manifestation(): void
    {
        $event = $this->publishedEvent('2026-09-10', 'Otkazani program');
        $manifestation = $this->publishManifestation($event, 'MF otkazan program');
        $this->eventLifecycle->cancel($event->fresh(), $this->editor, 'Razlog');

        Carbon::setTestNow(Carbon::parse('2026-09-10 18:00:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);

        $this->get(route('cultural-calendar.manifestations'))
            ->assertOk()
            ->assertSee('Program otkazan', false)
            ->assertSee('MF otkazan program', false);
        $this->get(route('cultural-calendar.manifestation', $manifestation))
            ->assertOk()
            ->assertSee('Svi događaji u programu ove manifestacije su', false)
            ->assertSee('Otkazani program', false);

        $homepage = app(CulturalPublicManifestationQuery::class)->homepageCurrentAndUpcoming();
        $this->assertFalse($homepage->contains(fn (CulturalManifestation $row): bool => (int) $row->id === (int) $manifestation->id));

        Carbon::setTestNow(Carbon::parse('2026-09-11 00:00:01', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);
    }

    public function test_manifestation_without_public_dates_archives_on_next_run(): void
    {
        $event = $this->publishedEvent('2026-10-01', 'Jedini');
        $manifestation = $this->publishManifestation($event, 'MF bez datuma');
        $event->update([
            'status' => CulturalEventEntry::STATUS_ARCHIVED,
            'archived_from_status' => null,
        ]);

        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);
    }

    public function test_manual_period_still_archives_only_after_manual_end(): void
    {
        $event = $this->publishedEvent('2026-11-01', 'Rucni');
        $manifestation = $this->manifestationLifecycle->publishDirectly(
            $this->manifestationWriter->createDraft($this->editor, [
                'naziv' => 'MF rucni',
                'event_entry_ids' => [$event->id],
                'period_start' => '2026-11-01',
                'period_end' => '2026-11-05',
            ]),
            $this->editor
        );

        Carbon::setTestNow(Carbon::parse('2026-11-05 23:59:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-11-06 00:00:01', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);
    }

    public function test_publish_is_refused_while_linked_to_archived_manifestation_and_editor_can_detach(): void
    {
        $published = $this->publishedEvent('2026-02-01', 'Stari');
        $draft = $this->draftEvent('Novi nacrt');
        $this->occurrenceWriter->create($draft, [
            'datum' => now()->addDays(10)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $manifestation = $this->manifestationLifecycle->publishDirectly(
            $this->manifestationWriter->createDraft($this->editor, [
                'naziv' => 'MF arhiva veza',
                'event_entry_ids' => [$published->id, $draft->id],
            ]),
            $this->editor
        );

        Carbon::setTestNow(Carbon::parse('2026-02-03 12:00:00', 'Europe/Belgrade'));
        $this->artisan('cultural-calendar:process-event-lifecycle')->assertSuccessful();
        $this->assertSame(CulturalManifestation::STATUS_ARCHIVED, $manifestation->fresh()->status);

        try {
            $this->eventLifecycle->publishDirectly($draft->fresh(), $this->editor);
            $this->fail('Objava je morala biti odbijena.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('arhiviranom manifestacijom', $e->getMessage());
        }
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $draft->fresh()->status);
        $this->assertSame($manifestation->id, $draft->fresh()->manifestation_id);

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.events.detach', $manifestation), [
                'event_entry_id' => $draft->id,
            ])
            ->assertRedirect();

        $this->assertNull($draft->fresh()->manifestation_id);
        $this->eventLifecycle->publishDirectly($draft->fresh(), $this->editor);
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $draft->fresh()->status);

        $this->get(route('cultural-calendar.manifestation', $manifestation))
            ->assertOk()
            ->assertSee('Stari', false)
            ->assertDontSee('Novi nacrt', false);
    }

    public function test_preview_command_is_read_only(): void
    {
        $event = $this->publishedEvent('2026-01-15', 'Pregled');
        $manifestation = $this->publishManifestation($event, 'MF pregled');
        Carbon::setTestNow(Carbon::parse('2026-01-16 12:00:00', 'Europe/Belgrade'));

        $beforeManifestation = $manifestation->fresh()->status;
        $beforeEvent = $event->fresh()->status;
        $beforeOccurrence = $event->occurrences()->firstOrFail()->status;
        $activityBefore = DB::table('cultural_activity_records')->count();

        $this->artisan('cultural-calendar:preview-manifestation-archive')
            ->assertSuccessful()
            ->expectsOutputToContain('READ-ONLY')
            ->expectsOutputToContain('MF pregled');

        $this->assertSame($beforeManifestation, $manifestation->fresh()->status);
        $this->assertSame($beforeEvent, $event->fresh()->status);
        $this->assertSame($beforeOccurrence, $event->occurrences()->firstOrFail()->status);
        $this->assertSame($activityBefore, DB::table('cultural_activity_records')->count());
    }

    public function test_cancelled_manifestation_leaves_list_when_archive_deadline_passes(): void
    {
        $event = $this->publishedEvent('2026-12-01', 'Otkazana mf dogadjaj');
        $manifestation = $this->publishManifestation($event, 'MF otkazana lista');
        $this->manifestationLifecycle->cancel($manifestation, $this->editor);
        $this->eventLifecycle->cancel($event->fresh(), $this->editor, 'Razlog');

        Carbon::setTestNow(Carbon::parse('2026-12-01 15:00:00', 'Europe/Belgrade'));
        $this->get(route('cultural-calendar.manifestations'))
            ->assertOk()
            ->assertSee('MF otkazana lista', false);

        Carbon::setTestNow(Carbon::parse('2026-12-02 00:00:01', 'Europe/Belgrade'));
        $this->get(route('cultural-calendar.manifestations'))
            ->assertOk()
            ->assertDontSee('MF otkazana lista', false);
    }

    private function publishManifestation(CulturalEventEntry $event, string $name): CulturalManifestation
    {
        return $this->manifestationLifecycle->publishDirectly(
            $this->manifestationWriter->createDraft($this->editor, [
                'naziv' => $name,
                'event_entry_ids' => [$event->id],
            ]),
            $this->editor
        );
    }

    private function draftEvent(string $title): CulturalEventEntry
    {
        $category = CulturalCategory::create([
            'naziv' => 'Kat '.uniqid(),
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);

        return $this->eventWriter->createDraft($this->editor, [
            'naslov' => $title,
            'category_id' => $category->id,
        ]);
    }

    private function publishedEvent(string $date, string $title): CulturalEventEntry
    {
        $entry = $this->draftEvent($title);
        $writeDate = $this->writableDate($date);
        $this->occurrenceWriter->create($entry, [
            'datum' => $writeDate,
            'cjelodnevno' => true,
        ]);
        $this->eventLifecycle->publishDirectly($entry->fresh(), $this->editor);
        if ($writeDate !== $date) {
            $entry->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();
        }

        return $entry->fresh(['occurrences']);
    }

    private function publishedTimedEvent(string $date, string $from, ?string $to, string $title): CulturalEventEntry
    {
        $entry = $this->draftEvent($title);
        $writeDate = $this->writableDate($date);
        $payload = [
            'datum' => $writeDate,
            'vrijeme_od' => $from,
            'cjelodnevno' => false,
        ];
        if ($to !== null) {
            $payload['vrijeme_do'] = $to;
        }
        $this->occurrenceWriter->create($entry, $payload);
        $this->eventLifecycle->publishDirectly($entry->fresh(), $this->editor);
        if ($writeDate !== $date) {
            $entry->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();
        }

        return $entry->fresh(['occurrences']);
    }

    private function pendingEvent(string $date, string $title): CulturalEventEntry
    {
        $organizer = $this->organizer();
        $category = CulturalCategory::create([
            'naziv' => 'Kat '.uniqid(),
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $entry = $this->eventWriter->createDraft($this->editor, [
            'naslov' => $title,
            'category_id' => $category->id,
            'organizer_id' => $organizer->id,
        ]);
        $this->occurrenceWriter->create($entry, [
            'datum' => $date,
            'cjelodnevno' => true,
        ]);
        $this->eventLifecycle->submitForApproval($entry->fresh(), CulturalEventSubmitActor::forEntry($entry->fresh()));

        return $entry->fresh(['occurrences']);
    }

    private function organizer(): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'Org CR021 '.uniqid(),
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $request->proposed_naziv,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }

    private function writableDate(string $date): string
    {
        $probe = new CulturalOccurrence([
            'datum' => $date,
            'cjelodnevno' => true,
        ]);

        return $probe->isExpiredAt(now('Europe/Belgrade'))
            ? now('Europe/Belgrade')->addDays(20)->toDateString()
            : $date;
    }
}
