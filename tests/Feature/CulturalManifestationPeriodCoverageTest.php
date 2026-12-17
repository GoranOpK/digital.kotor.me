<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CulturalManifestationPeriodCoverageTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $otherModerator;

    private CulturalOrganizer $organizer;

    private CulturalOrganizer $otherOrganizer;

    private EventWriter $eventWriter;

    private EventLifecycle $eventLifecycle;

    private OccurrenceWriter $occurrenceWriter;

    private OccurrenceLifecycle $occurrenceLifecycle;

    private OccurrenceGenerator $generator;

    private ManifestationWriter $manifestationWriter;

    private ManifestationLifecycle $manifestationLifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $korisnikId = Role::where('name', 'korisnik')->firstOrFail()->id;
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->otherModerator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);

        $this->organizer = $this->makeOrganizer('Org period');
        $this->otherOrganizer = $this->makeOrganizer('Org drugi');
        $this->grant($this->moderator, $this->organizer);
        $this->grant($this->otherModerator, $this->otherOrganizer);

        $this->eventWriter = app(EventWriter::class);
        $this->eventLifecycle = app(EventLifecycle::class);
        $this->occurrenceWriter = app(OccurrenceWriter::class);
        $this->occurrenceLifecycle = app(OccurrenceLifecycle::class);
        $this->generator = app(OccurrenceGenerator::class);
        $this->manifestationWriter = app(ManifestationWriter::class);
        $this->manifestationLifecycle = app(ManifestationLifecycle::class);
    }

    public function test_moderator_http_stores_both_period_dates(): void
    {
        $this->setContext($this->moderator, $this->organizer);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-manifestations.store'), [
                'naziv' => 'Moderatorski par',
                'period_start' => '2026-06-01',
                'period_end' => '2026-06-30',
            ])
            ->assertRedirect();

        $manifestation = CulturalManifestation::query()->where('naziv', 'Moderatorski par')->firstOrFail();
        $this->assertSame($this->organizer->id, $manifestation->organizer_id);
        $this->assertSame($this->moderator->id, $manifestation->created_by);
        $this->assertSame('2026-06-01', $manifestation->period_start->toDateString());
        $this->assertSame('2026-06-30', $manifestation->period_end->toDateString());
        $this->assertTrue($manifestation->isDraft());
    }

    public function test_moderator_http_rejects_a_single_period_date(): void
    {
        $manifestation = $this->moderatorDraft('Jedan datum', '2026-06-01', '2026-06-30');
        $this->setContext($this->moderator, $this->organizer);

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-manifestations.update', $manifestation), [
                'naziv' => 'Jedan datum',
                'period_start' => '2026-07-01',
            ])
            ->assertSessionHasErrors('period_start');

        $fresh = $manifestation->fresh();
        $this->assertSame('Jedan datum', $fresh->naziv);
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-30', $fresh->period_end->toDateString());
    }

    public function test_moderator_http_clearing_both_dates_returns_to_automatic_period(): void
    {
        $manifestation = $this->moderatorDraft('Brisanje para', '2026-06-01', '2026-06-30');
        $this->setContext($this->moderator, $this->organizer);

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-manifestations.update', $manifestation), [
                'naziv' => 'Brisanje para',
                'period_start' => '',
                'period_end' => '',
            ])
            ->assertRedirect();

        $fresh = $manifestation->fresh();
        $this->assertNull($fresh->period_start);
        $this->assertNull($fresh->period_end);
        $this->assertTrue($fresh->isDraft());
    }

    public function test_moderator_http_omitted_period_fields_preserve_the_stored_pair(): void
    {
        $manifestation = $this->moderatorDraft('Bez polja', '2026-06-01', '2026-06-30');
        $this->setContext($this->moderator, $this->organizer);

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-manifestations.update', $manifestation), [
                'naziv' => 'Bez polja, novi naziv',
            ])
            ->assertRedirect();

        $fresh = $manifestation->fresh();
        $this->assertSame('Bez polja, novi naziv', $fresh->naziv);
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-30', $fresh->period_end->toDateString());
    }

    public function test_moderator_period_update_keeps_existing_authorization_limits(): void
    {
        $manifestation = $this->moderatorDraft('Tuđi period', '2026-06-01', '2026-06-30');
        $this->setContext($this->otherModerator, $this->otherOrganizer);

        $this->actingAs($this->otherModerator)
            ->put(route('cultural-moderator-manifestations.update', $manifestation), [
                'naziv' => 'Tuđi period',
                'period_start' => '2026-08-01',
                'period_end' => '2026-08-31',
            ])
            ->assertForbidden();

        $this->actingAs($this->editor)
            ->post(route('cultural-moderator-manifestations.store'), [
                'naziv' => 'Urednik ne smije ovdje',
                'period_start' => '2026-06-01',
                'period_end' => '2026-06-30',
            ])
            ->assertForbidden();

        $fresh = $manifestation->fresh();
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-30', $fresh->period_end->toDateString());
        $this->assertNull(CulturalManifestation::query()->where('naziv', 'Urednik ne smije ovdje')->first());
    }

    public function test_submit_for_approval_rejects_inconsistency_and_passes_after_it_is_removed(): void
    {
        $event = $this->draftEvent('2026-07-15', $this->organizer->id);
        $manifestation = $this->manifestationWriter->createDraft($this->moderator, [
            'naziv' => 'Slanje',
            'organizer_id' => $this->organizer->id,
            'event_entry_ids' => [$event->id],
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
        ]);
        $before = $manifestation->fresh();

        try {
            $this->manifestationLifecycle->submitForApproval($manifestation, $this->moderator);
            $this->fail('Neusklađena manifestacija je poslata na odobrenje.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('ne može biti poslata na odobrenje', $e->getMessage());
        }

        $rejected = $manifestation->fresh();
        $this->assertTrue($rejected->isDraft());
        $this->assertNull($rejected->first_submitted_at);
        $this->assertSame($before->naziv, $rejected->naziv);
        $this->assertSame('2026-06-01', $rejected->period_start->toDateString());
        $this->assertSame('2026-06-30', $rejected->period_end->toDateString());
        $this->assertSame($manifestation->id, $event->fresh()->manifestation_id);
        $this->assertSame('2026-07-15', $event->occurrences()->first()->datum->toDateString());

        $this->manifestationWriter->updateContent($rejected, $this->moderator, [
            'period_start' => '2026-07-01',
            'period_end' => '2026-07-31',
        ]);

        $submitted = $this->manifestationLifecycle->submitForApproval($rejected->fresh(), $this->moderator);
        $this->assertTrue($submitted->isPendingApproval());
        $this->assertNotNull($submitted->first_submitted_at);
        $this->assertSame('2026-07-01', $submitted->period_start->toDateString());
        $this->assertSame('2026-07-31', $submitted->period_end->toDateString());
    }

    public function test_returned_manifestation_can_save_inconsistent_period_but_cannot_be_resubmitted(): void
    {
        $event = $this->draftEvent('2026-06-15', $this->organizer->id);
        $manifestation = $this->manifestationWriter->createDraft($this->moderator, [
            'naziv' => 'Vraćena',
            'organizer_id' => $this->organizer->id,
            'event_entry_ids' => [$event->id],
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
        ]);
        $this->manifestationLifecycle->submitForApproval($manifestation, $this->moderator);
        $this->manifestationLifecycle->returnToRevision($manifestation->fresh(), $this->editor);
        $this->setContext($this->moderator, $this->organizer);

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-manifestations.update', $manifestation->fresh()), [
                'naziv' => 'Vraćena',
                'period_start' => '2026-06-01',
                'period_end' => '2026-06-10',
            ])
            ->assertRedirect();

        $saved = $manifestation->fresh();
        $this->assertTrue($saved->isReturnedForRevision());
        $this->assertSame('2026-06-01', $saved->period_start->toDateString());
        $this->assertSame('2026-06-10', $saved->period_end->toDateString());

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-manifestations.edit', $saved))
            ->assertOk()
            ->assertSee('van ručno definisanog perioda')
            ->assertSee('15.06.2026');

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-manifestations.submit', $saved))
            ->assertSessionHasErrors('domain');

        $blocked = $saved->fresh();
        $this->assertTrue($blocked->isReturnedForRevision());
        $this->assertSame('2026-06-01', $blocked->period_start->toDateString());
        $this->assertSame('2026-06-10', $blocked->period_end->toDateString());
        $this->assertSame('2026-06-15', $event->fresh()->occurrences()->first()->datum->toDateString());
    }

    public function test_generator_rejects_dates_outside_published_manual_period_without_partial_rows(): void
    {
        $published = $this->publishedEvent('2026-06-05');
        $manifestation = $this->publishWithPeriod($published, '2026-06-01', '2026-06-10');
        $draft = $this->draftEvent('2026-06-05');
        $this->manifestationWriter->linkEvent($manifestation, $draft->id, $this->editor);
        $beforeIds = $draft->occurrences()->pluck('id')->all();

        try {
            $this->generator->generate($draft->fresh(), [
                'recurrence_type' => 'daily',
                'start_date' => '2026-06-08',
                'count' => 4,
                'cjelodnevno' => true,
            ]);
            $this->fail('Generator je sačuvao termin van ručnog perioda.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('van ručno definisanog perioda', $e->getMessage());
        }

        $dates = CulturalOccurrence::query()
            ->where('event_entry_id', $draft->id)
            ->orderBy('datum')
            ->pluck('datum')
            ->map(fn ($datum) => $datum->toDateString())
            ->all();
        $this->assertSame(['2026-06-05'], $dates);
        $this->assertSame($beforeIds, $draft->occurrences()->pluck('id')->all());
        $fresh = $manifestation->fresh();
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-10', $fresh->period_end->toDateString());
    }

    public function test_generator_accepts_dates_inside_published_manual_period(): void
    {
        $published = $this->publishedEvent('2026-06-05');
        $manifestation = $this->publishWithPeriod($published, '2026-06-01', '2026-06-10');
        $draft = $this->draftEvent('2026-06-04');
        $this->manifestationWriter->linkEvent($manifestation, $draft->id, $this->editor);

        $created = $this->generator->generate($draft->fresh(), [
            'recurrence_type' => 'daily',
            'start_date' => '2026-06-06',
            'count' => 3,
            'cjelodnevno' => true,
        ]);

        $this->assertSame(
            ['2026-06-06', '2026-06-07', '2026-06-08'],
            $created->map(fn (CulturalOccurrence $occurrence) => $occurrence->datum->toDateString())->all()
        );
        $fresh = $manifestation->fresh();
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-10', $fresh->period_end->toDateString());
    }

    public function test_resume_outside_published_manual_period_keeps_the_previous_termin(): void
    {
        $event = $this->publishedEvent('2026-06-15');
        $manifestation = $this->publishWithPeriod($event, '2026-06-01', '2026-06-30');
        $occurrence = $event->occurrences()->firstOrFail();
        $this->occurrenceLifecycle->postpone($occurrence, 'Odgođeno');

        try {
            $this->occurrenceLifecycle->resumeWithNewTermin($occurrence->fresh(), [
                'datum' => '2026-07-15',
                'cjelodnevno' => true,
            ], $this->editor);
            $this->fail('Ponovno zakazivanje van perioda je prošlo.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('van ručno definisanog perioda', $e->getMessage());
        }

        $freshOccurrence = $occurrence->fresh();
        $this->assertSame(CulturalOccurrence::STATUS_POSTPONED, $freshOccurrence->status);
        $this->assertSame('2026-06-15', $freshOccurrence->datum->toDateString());
        $fresh = $manifestation->fresh();
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-30', $fresh->period_end->toDateString());
    }

    public function test_resume_inside_published_manual_period_succeeds(): void
    {
        $event = $this->publishedEvent('2026-06-15');
        $manifestation = $this->publishWithPeriod($event, '2026-06-01', '2026-06-30');
        $occurrence = $event->occurrences()->firstOrFail();
        $this->occurrenceLifecycle->postpone($occurrence, 'Odgođeno');

        $resumed = $this->occurrenceLifecycle->resumeWithNewTermin($occurrence->fresh(), [
            'datum' => '2026-06-20',
            'cjelodnevno' => true,
        ], $this->editor);

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $resumed->status);
        $this->assertSame('2026-06-20', $resumed->datum->toDateString());
        $this->assertSame($occurrence->id, $resumed->id);
        $fresh = $manifestation->fresh();
        $this->assertSame('2026-06-01', $fresh->period_start->toDateString());
        $this->assertSame('2026-06-30', $fresh->period_end->toDateString());
    }

    private function moderatorDraft(string $naziv, string $start, string $end): CulturalManifestation
    {
        return $this->manifestationWriter->createDraft($this->moderator, [
            'naziv' => $naziv,
            'organizer_id' => $this->organizer->id,
            'period_start' => $start,
            'period_end' => $end,
        ]);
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

    private function draftEvent(string $date, ?int $organizerId = null): CulturalEventEntry
    {
        $category = CulturalCategory::create([
            'naziv' => 'Kategorija '.uniqid(),
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $payload = [
            'naslov' => 'Događaj '.$date.' '.uniqid(),
            'category_id' => $category->id,
        ];
        if ($organizerId !== null) {
            $payload['organizer_id'] = $organizerId;
        }
        $entry = $this->eventWriter->createDraft($this->editor, $payload);
        $this->occurrenceWriter->create($entry, [
            'datum' => $date,
            'cjelodnevno' => true,
        ]);

        return $entry->fresh(['occurrences']);
    }

    private function publishedEvent(string $date): CulturalEventEntry
    {
        return $this->eventLifecycle->publishDirectly($this->draftEvent($date), $this->editor)->fresh(['occurrences']);
    }

    private function setContext(User $moderator, CulturalOrganizer $organizer): void
    {
        CulturalOrganizerContext::clear();
        $this->actingAs($moderator)
            ->post(route('cultural-moderator-context.update'), ['organizer_id' => $organizer->id]);
    }

    private function grant(User $user, CulturalOrganizer $organizer): void
    {
        CulturalModeratorAuthorization::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'organizer_id' => $organizer->id,
            ],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );
    }

    private function makeOrganizer(string $name): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $name,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $name,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }
}
