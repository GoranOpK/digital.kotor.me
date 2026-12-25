<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalCalendar\CulturalPublicManifestationQuery;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationPeriodCalculator;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CulturalManifestationPeriodConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private EventWriter $eventWriter;

    private EventLifecycle $eventLifecycle;

    private OccurrenceWriter $occurrenceWriter;

    private OccurrenceLifecycle $occurrenceLifecycle;

    private ManifestationWriter $manifestationWriter;

    private ManifestationLifecycle $manifestationLifecycle;

    private ManifestationPeriodCalculator $calculator;

    private ManifestationPeriodConsistency $consistency;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.timezone' => 'Europe/Belgrade']);
        $this->seed(RoleSeeder::class);
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->eventWriter = app(EventWriter::class);
        $this->eventLifecycle = app(EventLifecycle::class);
        $this->occurrenceWriter = app(OccurrenceWriter::class);
        $this->occurrenceLifecycle = app(OccurrenceLifecycle::class);
        $this->manifestationWriter = app(ManifestationWriter::class);
        $this->manifestationLifecycle = app(ManifestationLifecycle::class);
        $this->calculator = app(ManifestationPeriodCalculator::class);
        $this->consistency = app(ManifestationPeriodConsistency::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_null_pair_keeps_derived_period_and_archive_behaviour(): void
    {
        $event = $this->publishedEvent('2020-01-10');
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Automatski',
            'event_entry_ids' => [$event->id],
        ]);
        $manifestation = $this->manifestationLifecycle->publishDirectly($manifestation, $this->editor);

        $this->assertNull($manifestation->period_start);
        $this->assertNull($manifestation->period_end);
        $period = $this->calculator->calculate($manifestation);
        $this->assertSame('2020-01-10', $period['start']->toDateString());
        $this->assertSame('2020-01-10', $period['end']->toDateString());
        $this->assertTrue($this->calculator->hasExpired($manifestation));
        $this->assertSame([], $this->consistency->conflicts($manifestation));

        $archived = $this->manifestationLifecycle->archiveIfEligible($manifestation->fresh());
        $this->assertTrue($archived->isArchived());
    }

    public function test_pair_rules_and_draft_warning_without_blocking_save(): void
    {
        $event = $this->draftEvent('2027-07-01');
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Par',
            'event_entry_ids' => [$event->id],
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-01',
        ]);

        $this->assertSame('2027-06-01', $manifestation->period_start->toDateString());
        $this->assertSame('2027-06-01', $manifestation->period_end->toDateString());
        $this->assertNotSame([], $this->consistency->conflicts($manifestation));

        try {
            $this->manifestationWriter->updateContent($manifestation, $this->editor, [
                'period_start' => '2027-06-02',
            ]);
            $this->fail('Nepotpun par je prošao.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('početak i završetak', $e->getMessage());
        }

        try {
            $this->manifestationWriter->updateContent($manifestation->fresh(), $this->editor, [
                'period_start' => '2027-06-10',
                'period_end' => '2027-06-01',
            ]);
            $this->fail('Kraj prije početka je prošao.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('prije početka', $e->getMessage());
        }

        $saved = $this->manifestationWriter->updateContent($manifestation->fresh(), $this->editor, [
            'naziv' => 'Par sačuvan',
        ]);
        $this->assertSame('2027-06-01', $saved->period_start->toDateString());
        $this->assertSame('2027-06-01', $saved->period_end->toDateString());

        $cleared = $this->manifestationWriter->updateContent($saved, $this->editor, [
            'period_start' => null,
            'period_end' => null,
        ]);
        $this->assertNull($cleared->period_start);
        $this->assertNull($cleared->period_end);
        $this->assertSame([], $this->consistency->conflicts($cleared));
    }

    public function test_inconsistent_manifestation_cannot_be_submitted_or_published(): void
    {
        $event = $this->publishedEvent('2027-07-15');
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Van perioda',
            'event_entry_ids' => [$event->id],
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-30',
        ]);

        $this->expectException(CulturalEventDomainException::class);
        $this->manifestationLifecycle->publishDirectly($manifestation, $this->editor);
    }

    public function test_http_publish_and_partial_pair_do_not_change_state(): void
    {
        $event = $this->publishedEvent('2027-07-15');
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'HTTP',
            'event_entry_ids' => [$event->id],
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-30',
        ]);

        $this->actingAs($this->editor)
            ->put(route('cultural-manifestations.update', $manifestation), [
                'naziv' => 'HTTP',
                'period_start' => '2027-06-01',
            ])
            ->assertSessionHasErrors('period_start');
        $this->assertSame('2027-06-30', $manifestation->fresh()->period_end->toDateString());

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.publish', $manifestation))
            ->assertSessionHasErrors('domain');
        $this->assertTrue($manifestation->fresh()->isDraft());

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.edit', $manifestation))
            ->assertOk()
            ->assertSee('van ručno definisanog perioda');
    }

    public function test_published_mutation_cannot_create_inconsistency_and_manual_dates_stay(): void
    {
        $inside = $this->publishedEvent('2027-06-15');
        $manifestation = $this->publishWithPeriod($inside, '2027-06-01', '2027-06-30');
        $outside = $this->draftEvent('2027-08-01');

        try {
            $this->manifestationWriter->linkEvent($manifestation, $outside->id, $this->editor);
            $this->fail('Veza van perioda je prošla.');
        } catch (CulturalEventDomainException) {
            $this->assertNull($outside->fresh()->manifestation_id);
        }

        try {
            $this->manifestationWriter->updateContent($manifestation->fresh(), $this->editor, [
                'period_start' => '2027-06-20',
                'period_end' => '2027-06-30',
            ]);
            $this->fail('Suženje preko postojećeg termina je prošlo.');
        } catch (CulturalEventDomainException) {
            $fresh = $manifestation->fresh();
            $this->assertSame('2027-06-01', $fresh->period_start->toDateString());
            $this->assertSame('2027-06-30', $fresh->period_end->toDateString());
        }

        $draft = $this->draftEvent('2027-06-10');
        $this->manifestationWriter->linkEvent($manifestation->fresh(), $draft->id, $this->editor);
        try {
            $this->occurrenceWriter->update($draft->occurrences()->first(), ['datum' => '2027-08-02']);
            $this->fail('Izmjena termina van perioda je prošla.');
        } catch (CulturalEventDomainException) {
            $this->assertSame('2027-06-10', $draft->occurrences()->first()->datum->toDateString());
        }
    }

    public function test_event_status_transitions_do_not_create_period_inconsistency(): void
    {
        $event = $this->draftEvent('2027-06-10');
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Status događaja',
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-30',
        ]);
        $manifestation->status = CulturalManifestation::STATUS_PUBLISHED;
        $manifestation->published_at = now();
        $manifestation->save();
        $this->manifestationWriter->linkEvent($manifestation->fresh(), $event->id, $this->editor);

        $published = $this->eventLifecycle->publishDirectly($event->fresh(), $this->editor);
        $this->assertTrue($published->isPublished());
        $this->assertSame([], $this->consistency->conflicts($manifestation->fresh()));
        $this->assertSame('2027-06-01', $manifestation->fresh()->period_start->toDateString());

        $this->eventLifecycle->cancel($published->fresh(), $this->editor, 'Otkaz');
        $this->assertSame([], $this->consistency->conflicts($manifestation->fresh()));
        $this->assertSame('2027-06-30', $manifestation->fresh()->period_end->toDateString());
    }

    public function test_postponed_and_cancelled_terms_leave_the_consistency_set(): void
    {
        $event = $this->draftEvent('2027-07-01');
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Odgođen',
            'event_entry_ids' => [$event->id],
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-30',
        ]);
        $this->assertNotSame([], $this->consistency->conflicts($manifestation));

        $occurrence = $event->occurrences()->first();
        $this->occurrenceLifecycle->postpone($occurrence, 'Kasni');
        $this->assertSame([], $this->consistency->conflicts($manifestation->fresh()));

        $second = $this->occurrenceWriter->create($event->fresh(), [
            'datum' => '2027-07-02',
            'cjelodnevno' => true,
        ]);
        $this->assertNotSame([], $this->consistency->conflicts($manifestation->fresh()));
        $this->occurrenceLifecycle->cancel($second, 'Otkaz');
        $this->assertSame([], $this->consistency->conflicts($manifestation->fresh()));
    }

    public function test_manual_end_lasts_until_end_of_day_in_app_timezone(): void
    {
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Kraj dana',
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-01',
        ]);
        $manifestation->status = CulturalManifestation::STATUS_PUBLISHED;
        $manifestation->save();

        $this->assertFalse($this->calculator->hasExpired(
            $manifestation,
            Carbon::parse('2027-06-01 23:59:59', 'Europe/Belgrade')
        ));
        $this->assertTrue($this->calculator->hasExpired(
            $manifestation,
            Carbon::parse('2027-06-02 00:00:00', 'Europe/Belgrade')
        ));
        $this->assertTrue($this->calculator->hasExpired(
            $manifestation,
            Carbon::parse('2027-06-01 22:30:00', 'UTC')
        ));

        $manifestation->status = CulturalManifestation::STATUS_CANCELLED;
        $manifestation->cancelled_at = now();
        $manifestation->save();
        $visible = app(CulturalPublicManifestationQuery::class)
            ->base(Carbon::parse('2027-06-01 12:00:00', 'Europe/Belgrade'))
            ->pluck('id')
            ->all();
        $this->assertContains($manifestation->id, $visible);
    }

    public function test_manual_period_wins_public_sort_key_over_derived_dates(): void
    {
        $event = $this->publishedEvent('2027-06-15');
        $manifestation = $this->publishWithPeriod($event, '2027-06-01', '2027-06-30');

        $row = app(CulturalPublicManifestationQuery::class)
            ->orderedForActiveList()
            ->where('cultural_manifestations.id', $manifestation->id)
            ->first();

        $this->assertSame('2027-06-01', Carbon::parse($row->getAttribute('derived_period_start'))->toDateString());
        $this->assertSame('2027-06-30', Carbon::parse($row->getAttribute('derived_period_end'))->toDateString());
    }

    public function test_archive_rechecks_expiry_after_lock(): void
    {
        $event = $this->publishedEvent('2027-06-01');
        $manifestation = $this->publishWithPeriod($event, '2027-06-01', '2027-06-01');
        Carbon::setTestNow(Carbon::parse('2027-06-02 00:00:00', 'Europe/Belgrade'));
        $this->assertTrue($this->calculator->hasExpired($manifestation->fresh()));

        $manifestation->period_end = '2027-06-03';
        $manifestation->save();

        $this->expectException(CulturalEventDomainException::class);
        $this->manifestationLifecycle->archiveIfEligible($manifestation->fresh());
    }

    private function publishWithPeriod(CulturalEventEntry $event, string $start, string $end): CulturalManifestation
    {
        $manifestation = $this->manifestationWriter->createDraft($this->editor, [
            'naziv' => 'Objavljena '.$start,
            'event_entry_ids' => [$event->id],
            'period_start' => $start,
            'period_end' => $end,
        ]);

        return $this->manifestationLifecycle->publishDirectly($manifestation, $this->editor);
    }

    private function draftEvent(string $date): CulturalEventEntry
    {
        $category = CulturalCategory::create([
            'naziv' => 'Kategorija '.uniqid(),
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $entry = $this->eventWriter->createDraft($this->editor, [
            'naslov' => 'Događaj '.$date,
            'category_id' => $category->id,
        ]);
        $writeDate = $this->writableOccurrenceDate($date);
        $this->occurrenceWriter->create($entry, [
            'datum' => $writeDate,
            'cjelodnevno' => true,
        ]);
        if ($writeDate !== $date) {
            $entry->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();
        }

        return $entry->fresh(['occurrences']);
    }

    private function publishedEvent(string $date): CulturalEventEntry
    {
        $writeDate = $this->writableOccurrenceDate($date);
        $entry = $this->draftEvent($writeDate);
        $published = $this->eventLifecycle->publishDirectly($entry, $this->editor)->fresh(['occurrences']);
        if ($writeDate !== $date) {
            $published->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();
        }

        return $published->fresh(['occurrences']);
    }

    private function writableOccurrenceDate(string $date): string
    {
        $probe = new CulturalOccurrence([
            'datum' => $date,
            'cjelodnevno' => true,
        ]);

        return $probe->isExpiredAt(now('Europe/Belgrade'))
            ? now('Europe/Belgrade')->addDays(30)->toDateString()
            : $date;
    }
}
