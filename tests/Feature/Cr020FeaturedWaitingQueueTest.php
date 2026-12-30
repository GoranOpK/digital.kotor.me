<?php

namespace Tests\Feature;

use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalFeaturedQueueEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventLifecycleMaintenance;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedApprovalBackfill;
use App\Services\CulturalEventDomain\FeaturedQueueService;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalEditorPendingInbox;
use Illuminate\Support\Facades\DB;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr020FeaturedWaitingQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regularUser;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    private EventWriter $writer;

    private EventLifecycle $lifecycle;

    private OccurrenceWriter $occurrenceWriter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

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
        $this->category = CulturalCategory::create([
            'naziv' => 'CR020',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR020 org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR020 org',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
        CulturalModeratorAuthorization::query()->updateOrCreate(
            ['user_id' => $this->moderator->id, 'organizer_id' => $this->organizer->id],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );

        $this->writer = app(EventWriter::class);
        $this->lifecycle = app(EventLifecycle::class);
        $this->occurrenceWriter = app(OccurrenceWriter::class);
    }

    public function test_publish_with_free_slot_features_immediately(): void
    {
        $entry = $this->makeReadyDraft('Slobodno', true, now()->addDays(3)->toDateString());
        $this->lifecycle->publishDirectly($entry, $this->editor);

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);
        $this->assertFalse($entry->isQueuedForFeaturing());
        $this->assertSame(1, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_earlier_editor_candidate_becomes_featured_and_lowest_moves_to_queue(): void
    {
        $featured = $this->occupyThreeSlots();
        $entry = $this->makeReadyDraft('Raniji urednicki', true, now()->addDay()->toDateString());
        $this->lifecycle->publishDirectly($entry, $this->editor);

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);
        $this->assertFalse($entry->isQueuedForFeaturing());
        $this->assertTrue((bool) $featured[0]->fresh()->featured);
        $this->assertTrue((bool) $featured[1]->fresh()->featured);
        $this->assertFalse((bool) $featured[2]->fresh()->featured);
        $this->assertTrue($featured[2]->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertSame(1, CulturalActivityRecord::query()
            ->where('target_id', $featured[2]->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_31)['type'])
            ->count());
        $this->assertSame(0, CulturalActivityRecord::query()
            ->where('target_id', $featured[2]->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_08)['type'])
            ->count());
    }

    public function test_earlier_moderator_candidate_becomes_featured_after_approval(): void
    {
        $featured = $this->occupyThreeSlots();
        $entry = $this->writer->createDraft($this->moderator, [
            'naslov' => 'Raniji moderatorski',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'featured' => true,
        ]);
        $this->occurrenceWriter->create($entry, [
            'datum' => now()->addDay()->toDateString(),
            'cjelodnevno' => true,
        ]);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);
        $this->lifecycle->approve($entry->fresh(), $this->editor);

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);
        $this->assertFalse($entry->isQueuedForFeaturing());
        $this->assertTrue($featured[2]->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_later_candidate_still_queues_when_limit_is_full(): void
    {
        $featured = $this->occupyThreeSlots();
        $entry = $this->makeReadyDraft('Kasniji cetvrti', true, now()->addDays(30)->toDateString());
        $this->lifecycle->publishDirectly($entry, $this->editor);

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertFalse((bool) $entry->featured);
        $this->assertTrue($entry->isQueuedForFeaturing());
        foreach ($featured as $slot) {
            $this->assertTrue((bool) $slot->fresh()->featured);
        }
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_new_candidate_is_ranked_with_existing_queue_before_fill(): void
    {
        $featured = $this->occupyThreeSlots();
        $later = $this->makePublishedQueued('Kasniji red', now()->addDays(30)->toDateString());
        $expiredOccurrence = $featured[0]->occurrences()->firstOrFail();
        $expiredOccurrence->datum = now()->subDay()->toDateString();
        $expiredOccurrence->save();

        $this->assertSame(2, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertTrue($later->fresh()->isQueuedForFeaturing());

        $earlier = $this->makeReadyDraft('Raniji kandidat', true, now()->addDays(2)->toDateString());
        $this->lifecycle->publishDirectly($earlier, $this->editor);

        $this->assertTrue((bool) $earlier->fresh()->featured);
        $this->assertFalse($earlier->fresh()->isQueuedForFeaturing());
        $this->assertFalse((bool) $later->fresh()->featured);
        $this->assertTrue($later->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_unfeature_auto_fills_first_eligible_queued_event(): void
    {
        $featured = $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Prvi u redu', now()->addDays(30)->toDateString());

        $this->writer->updateContent($featured[1], $this->editor, ['featured' => false]);

        $this->assertTrue((bool) $queued->fresh()->featured);
        $this->assertFalse($queued->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_draft_and_pending_do_not_occupy_slot_or_enter_queue(): void
    {
        $this->occupyThreeSlots();
        $draft = $this->makeReadyDraft('Nacrt', true, now()->addDays(5)->toDateString());
        $this->assertTrue((bool) $draft->featured);
        $this->assertFalse($draft->isQueuedForFeaturing());
        $this->assertSame('Isticanje odobreno', $draft->featuredDisplayLabel());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());

        $pending = $this->writer->createDraft($this->moderator, [
            'naslov' => 'Na odobrenju',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'featured' => true,
        ]);
        $this->occurrenceWriter->create($pending, [
            'datum' => now()->addDays(5)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $this->lifecycle->submitForApproval($pending->fresh(), $this->moderator);
        $pending->refresh();
        $this->assertTrue($pending->isPendingApproval());
        $this->assertFalse($pending->isQueuedForFeaturing());
        $this->assertSame('Isticanje odobreno', $pending->featuredDisplayLabel());
        $this->assertSame(0, CulturalFeaturedQueueEntry::query()->where('event_entry_id', $pending->id)->count());
    }

    public function test_approve_already_decided_featuring_needs_no_extra_editor_action(): void
    {
        $this->occupyThreeSlots();
        $entry = $this->writer->createDraft($this->moderator, [
            'naslov' => 'Odobreno isticanje',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'featured' => true,
        ]);
        $this->occurrenceWriter->create($entry, [
            'datum' => now()->addDays(30)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);
        $approvedAt = $entry->fresh()->featured_approved_at?->toDateTimeString();
        $approvedBy = $entry->fresh()->featured_approved_by;
        $this->lifecycle->approve($entry->fresh(), $this->editor);

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue($entry->isQueuedForFeaturing());
        $this->assertSame('Na čekanju', $entry->featuredDisplayLabel());
        $this->assertSame($approvedAt, $entry->featured_approved_at?->toDateTimeString());
        $this->assertSame($approvedBy, $entry->featured_approved_by);
    }

    public function test_eligibility_loss_leaves_queue_or_unfeatures_without_auto_return(): void
    {
        $featured = $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Gubi podobnost', now()->addDays(30)->toDateString());
        $occurrence = $queued->occurrences()->firstOrFail();

        app(OccurrenceLifecycle::class)->postpone($occurrence, 'Odgodjeno', $this->editor);

        $queued->refresh();
        $this->assertFalse((bool) $queued->featured);
        $this->assertFalse($queued->isQueuedForFeaturing());

        $featured[0]->refresh();
        $featuredOccurrence = $featured[0]->occurrences()->firstOrFail();
        app(OccurrenceLifecycle::class)->postpone($featuredOccurrence, 'Odgodjeno', $this->editor);
        $featured[0]->refresh();
        $this->assertFalse((bool) $featured[0]->featured);
        $this->assertFalse($featured[0]->isQueuedForFeaturing());

        app(OccurrenceLifecycle::class)->resumeWithNewTermin($occurrence->fresh(), [
            'datum' => now()->addDays(9)->toDateString(),
            'cjelodnevno' => true,
        ], $this->editor);
        $queued->refresh();
        $this->assertFalse((bool) $queued->featured);
        $this->assertFalse($queued->isQueuedForFeaturing());
    }

    public function test_manual_queue_removal_requires_new_editor_decision(): void
    {
        $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Uklonjen', now()->addDays(30)->toDateString());

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-queue.remove', $queued))
            ->assertRedirect();

        $queued->refresh();
        $this->assertFalse($queued->isQueuedForFeaturing());
        $this->assertFalse((bool) $queued->featured);

        $this->writer->updateContent($queued, $this->editor, ['featured' => true]);
        $this->assertTrue($queued->fresh()->isQueuedForFeaturing());
    }

    public function test_lifecycle_job_reconciles_expired_featured_and_fills_queue(): void
    {
        $featured = $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Poslije isteka', now()->addDays(30)->toDateString());
        $occurrence = $featured[0]->occurrences()->firstOrFail();
        $occurrence->datum = now()->subDay()->toDateString();
        $occurrence->save();

        $this->assertSame(2, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertTrue((bool) $featured[0]->fresh()->featured);

        app(EventLifecycleMaintenance::class)->process();

        $this->assertFalse((bool) $featured[0]->fresh()->featured);
        $this->assertTrue((bool) $queued->fresh()->featured);
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_public_get_does_not_mutate_queue_or_featuring(): void
    {
        $featured = $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Javni GET', now()->addDays(30)->toDateString());
        $beforeQueue = CulturalFeaturedQueueEntry::query()->count();
        $beforeFeatured = CulturalEventEntry::query()->where('featured', true)->count();

        $this->get(route('cultural-calendar.index'))->assertOk();
        $this->get(route('cultural-calendar.show', $queued->id))->assertOk();

        $this->assertSame($beforeQueue, CulturalFeaturedQueueEntry::query()->count());
        $this->assertSame($beforeFeatured, CulturalEventEntry::query()->where('featured', true)->count());
        $this->assertTrue($queued->fresh()->isQueuedForFeaturing());
        $this->assertTrue((bool) $featured[0]->fresh()->featured);
    }

    public function test_create_publish_with_full_limit_shows_waiting_status_immediately(): void
    {
        $this->occupyThreeSlots();

        $response = $this->actingAs($this->editor)->post(
            route('cultural-event-entries.store'),
            $this->editorEventCreatePayload([
                'naslov' => 'Test istaknuti1.1',
                'category_id' => $this->category->id,
                'featured' => '1',
                'editor_action' => 'publish',
                'occurrences' => [[
                    'datum' => now()->addDays(30)->toDateString(),
                    'cjelodnevno' => '1',
                ]],
            ], $this->editor)
        );

        $entry = CulturalEventEntry::query()->where('naslov', 'Test istaknuti1.1')->firstOrFail();
        $response->assertRedirect(route('cultural-event-entries.edit', $entry));
        $response->assertSessionHas('status', 'Događaj je objavljen i stavljen u red čekanja za isticanje.');

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertFalse((bool) $entry->featured);
        $this->assertTrue($entry->isQueuedForFeaturing());
        $this->assertSame('Na čekanju', $entry->featuredDisplayLabel());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Događaj je objavljen i stavljen u red čekanja za isticanje.', false)
            ->assertSee('Isticanje: Na čekanju', false)
            ->assertSee('Ukloni iz reda', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index'))
            ->assertOk()
            ->assertSee('Test istaknuti1.1', false)
            ->assertSee('Na čekanju', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-editorial-dashboard.index'))
            ->assertOk()
            ->assertSee('Test istaknuti1.1', false)
            ->assertSee('Popunjena mjesta: 3 / 3', false);
    }

    public function test_editor_dashboard_and_filters_show_queue_moderator_cannot_remove(): void
    {
        $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Tabla red', now()->addDays(30)->toDateString(), '18:30:00');

        $this->actingAs($this->editor)
            ->get(route('cultural-editorial-dashboard.index'))
            ->assertOk()
            ->assertSee('Isticanje događaja', false)
            ->assertSee('Popunjena mjesta: 3 / 3', false)
            ->assertSee('Tabla red', false)
            ->assertSee('Ukloni iz reda', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', ['featured_queue' => 1]))
            ->assertOk()
            ->assertSee('Na čekanju', false)
            ->assertSee('Tabla red', false);

        $this->actingAs($this->moderator)
            ->post(route('cultural-event-entries.featured-queue.remove', $queued))
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->post(route('cultural-event-entries.featured-queue.remove', $queued))
            ->assertForbidden();

        $inbox = app(CulturalEditorPendingInbox::class)->snapshot();
        $this->assertFalse(collect($inbox['categories'])->contains(fn ($row) => str_contains(mb_strtolower($row['title']), 'čekanj')));
    }

    public function test_queue_order_uses_date_then_time_then_approved_at_then_id(): void
    {
        $this->occupyThreeSlots();
        $laterTime = $this->makePublishedQueued('Kasnije vrijeme', now()->addDays(30)->toDateString(), '18:00:00');
        $earlierTime = $this->makePublishedQueued('Ranije vrijeme', now()->addDays(30)->toDateString(), '10:00:00');

        $ranked = app(FeaturedQueueService::class)->rankedQueue();
        $this->assertSame($earlierTime->id, $ranked[0]['entry']->id);
        $this->assertSame($laterTime->id, $ranked[1]['entry']->id);
        $this->assertSame(1, $ranked[0]['position']);
    }

    public function test_equal_termin_prefers_earlier_original_approval_then_id(): void
    {
        $this->occupyThreeSlots();
        $first = $this->makePublishedQueued('Prvi odobren', now()->addDays(30)->toDateString(), '12:00:00');
        $second = $this->makePublishedQueued('Drugi odobren', now()->addDays(30)->toDateString(), '12:00:00');

        $ranked = app(FeaturedQueueService::class)->rankedQueue();
        $this->assertSame($first->id, $ranked[0]['entry']->id);
        $this->assertSame($second->id, $ranked[1]['entry']->id);
        $this->assertTrue($first->featured_approved_at->lte($second->featured_approved_at));
    }

    public function test_occurrence_change_reranks_featured_slots(): void
    {
        $featured = $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Pomjeren termin', now()->addDays(30)->toDateString());
        $occurrence = $queued->occurrences()->firstOrFail();

        app(OccurrenceLifecycle::class)->postponeWithNewTermin($occurrence, [
            'datum' => now()->addDay()->toDateString(),
            'cjelodnevno' => true,
        ], 'Novi termin', $this->editor);

        $queued->refresh();
        $this->assertTrue((bool) $queued->featured);
        $this->assertFalse($queued->isQueuedForFeaturing());
        $this->assertTrue($featured[2]->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
    }

    public function test_automatic_return_does_not_require_new_editor_decision(): void
    {
        $featured = $this->occupyThreeSlots();
        $waiting = $this->makePublishedQueued('Ceka povratak', now()->addDays(30)->toDateString());
        $originalAt = $waiting->featured_approved_at?->toDateTimeString();
        $originalBy = $waiting->featured_approved_by;

        $this->writer->updateContent($featured[0], $this->editor, ['featured' => false]);

        $waiting->refresh();
        $this->assertTrue((bool) $waiting->featured);
        $this->assertFalse($waiting->isQueuedForFeaturing());
        $this->assertSame($originalAt, $waiting->featured_approved_at?->toDateTimeString());
        $this->assertSame($originalBy, $waiting->featured_approved_by);
        $this->assertSame(1, CulturalActivityRecord::query()
            ->where('target_id', $waiting->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_29)['type'])
            ->count());
        $this->assertSame(0, CulturalActivityRecord::query()
            ->where('target_id', $waiting->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_07)['type'])
            ->where('occurred_at', '>', $waiting->featured_approved_at)
            ->count());
    }

    public function test_ordinary_save_and_auto_transition_preserve_original_approval(): void
    {
        $featured = $this->occupyThreeSlots();
        $draft = $this->makeReadyDraft('Cuvanje nacrta', true, now()->addDays(8)->toDateString());
        $draftAt = $draft->featured_approved_at?->toDateTimeString();
        $draftBy = $draft->featured_approved_by;

        $this->writer->updateContent($draft, $this->editor, [
            'naslov' => 'Cuvanje nacrta izmjena',
            'featured' => true,
        ]);
        $draft->refresh();
        $this->assertSame($draftAt, $draft->featured_approved_at?->toDateTimeString());
        $this->assertSame($draftBy, $draft->featured_approved_by);

        $entry = $this->makeReadyDraft('Auto prelaz', true, now()->addDay()->toDateString());
        $this->lifecycle->publishDirectly($entry, $this->editor);
        $publishedAt = $entry->fresh()->featured_approved_at?->toDateTimeString();
        $publishedBy = $entry->fresh()->featured_approved_by;
        $this->assertTrue((bool) $entry->fresh()->featured);

        $this->writer->updateContent($featured[0]->fresh(), $this->editor, [
            'naslov' => 'Slot 0 izmjena',
        ]);
        $featured[0]->refresh();
        $this->assertNotNull($featured[0]->featured_approved_at);

        app(OccurrenceLifecycle::class)->postponeWithNewTermin(
            $entry->fresh()->occurrences()->firstOrFail(),
            [
                'datum' => now()->addDays(40)->toDateString(),
                'cjelodnevno' => true,
            ],
            'Kasniji termin',
            $this->editor
        );
        $entry->refresh();
        $this->assertTrue($entry->isQueuedForFeaturing());
        $this->assertSame($publishedAt, $entry->featured_approved_at?->toDateTimeString());
        $this->assertSame($publishedBy, $entry->featured_approved_by);
    }

    public function test_manual_unfeature_and_eligibility_loss_prevent_unwanted_return(): void
    {
        $featured = $this->occupyThreeSlots();
        $this->writer->updateContent($featured[0], $this->editor, ['featured' => false]);
        $featured[0]->refresh();
        $this->assertFalse($featured[0]->hasFeaturingApproval());
        $this->assertFalse((bool) $featured[0]->featured);

        app(FeaturedQueueService::class)->reconcileAndFill();
        $featured[0]->refresh();
        $this->assertFalse((bool) $featured[0]->featured);
        $this->assertFalse($featured[0]->isQueuedForFeaturing());

        $queued = $this->makePublishedQueued('Gubitak pa povratak termina', now()->addDays(30)->toDateString());
        $occurrence = $queued->occurrences()->firstOrFail();
        app(OccurrenceLifecycle::class)->postpone($occurrence, 'Odgodjeno', $this->editor);
        $queued->refresh();
        $this->assertFalse($queued->hasFeaturingApproval());

        app(OccurrenceLifecycle::class)->resumeWithNewTermin($occurrence->fresh(), [
            'datum' => now()->addDays(2)->toDateString(),
            'cjelodnevno' => true,
        ], $this->editor);
        $queued->refresh();
        $this->assertFalse((bool) $queued->featured);
        $this->assertFalse($queued->isQueuedForFeaturing());
        $this->assertFalse($queued->hasFeaturingApproval());
    }

    public function test_create_publish_earlier_candidate_shows_featured_not_waiting(): void
    {
        $this->occupyThreeSlots();

        $response = $this->actingAs($this->editor)->post(
            route('cultural-event-entries.store'),
            $this->editorEventCreatePayload([
                'naslov' => 'Raniji javni ishod',
                'category_id' => $this->category->id,
                'featured' => '1',
                'editor_action' => 'publish',
                'occurrences' => [[
                    'datum' => now()->addDay()->toDateString(),
                    'cjelodnevno' => '1',
                ]],
            ], $this->editor)
        );

        $entry = CulturalEventEntry::query()->where('naslov', 'Raniji javni ishod')->firstOrFail();
        $response->assertRedirect(route('cultural-event-entries.edit', $entry));
        $response->assertSessionHas('status', 'Događaj je direktno objavljen.');
        $this->assertTrue((bool) $entry->fresh()->featured);
        $this->assertSame('Istaknut', $entry->fresh()->featuredDisplayLabel());
    }

    public function test_backfill_preserves_reliable_history_and_leaves_unknown_actor_null(): void
    {
        $queued = $this->makePublishedQueued('Backfill red', now()->addDays(30)->toDateString());
        $this->occupyThreeSlots();
        $queued = $this->makePublishedQueued('Backfill red 2', now()->addDays(31)->toDateString());

        DB::table('cultural_event_entries')->where('id', $queued->id)->update([
            'featured_approved_at' => null,
            'featured_approved_by' => null,
        ]);

        app(FeaturedApprovalBackfill::class)->run();
        $queued->refresh();
        $this->assertNotNull($queued->featured_approved_at);
        $this->assertSame($this->editor->id, $queued->featured_approved_by);

        $orphan = $this->writer->createDraft($this->editor, [
            'naslov' => 'Bez istorije',
            'category_id' => $this->category->id,
            'featured' => true,
        ]);
        DB::table('cultural_activity_records')->where('target_id', $orphan->id)->delete();
        DB::table('cultural_event_entries')->where('id', $orphan->id)->update([
            'featured_approved_at' => null,
            'featured_approved_by' => $this->editor->id,
            'created_by' => $this->editor->id,
        ]);

        app(FeaturedApprovalBackfill::class)->run();
        $orphan->refresh();
        $this->assertNotNull($orphan->featured_approved_at);
        $this->assertNull($orphan->featured_approved_by);
    }

    public function test_ranking_rollback_does_not_leave_partial_featured_state(): void
    {
        $featured = $this->occupyThreeSlots();
        $entry = $this->makeReadyDraft('Rollback kandidat', true, now()->addDay()->toDateString());

        DB::beginTransaction();
        try {
            $this->lifecycle->publishDirectly($entry, $this->editor);
            throw new \RuntimeException('CR-020 ranking rollback');
        } catch (\RuntimeException $e) {
            $this->assertSame('CR-020 ranking rollback', $e->getMessage());
            DB::rollBack();
        }

        $this->assertFalse($entry->fresh()->isPublished());
        foreach ($featured as $slot) {
            $this->assertTrue((bool) $slot->fresh()->featured);
            $this->assertFalse($slot->fresh()->isQueuedForFeaturing());
        }
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertSame(0, CulturalEventEntry::query()->where('featured', true)->whereHas('featuredQueueEntry')->count());
    }

    /**
     * @return list<CulturalEventEntry>
     */
    private function occupyThreeSlots(): array
    {
        $featured = [];
        for ($i = 0; $i < 3; $i++) {
            $entry = $this->makeReadyDraft('Slot '.$i, true, now()->addDays(20 + $i)->toDateString());
            $this->lifecycle->publishDirectly($entry, $this->editor);
            $featured[] = $entry->fresh();
        }

        return $featured;
    }

    private function makePublishedQueued(string $naslov, string $datum, ?string $vrijemeOd = null): CulturalEventEntry
    {
        $entry = $this->makeReadyDraft($naslov, true, $datum, $vrijemeOd);
        $this->lifecycle->publishDirectly($entry, $this->editor);

        return $entry->fresh();
    }

    private function makeReadyDraft(string $naslov, bool $featured, string $datum, ?string $vrijemeOd = null): CulturalEventEntry
    {
        $entry = $this->writer->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'featured' => $featured,
        ]);
        $payload = [
            'datum' => $datum,
            'cjelodnevno' => $vrijemeOd === null,
        ];
        if ($vrijemeOd !== null) {
            $payload['vrijeme_od'] = $vrijemeOd;
            $payload['cjelodnevno'] = false;
        }
        $this->occurrenceWriter->create($entry, $payload);

        return $entry->fresh();
    }
}
