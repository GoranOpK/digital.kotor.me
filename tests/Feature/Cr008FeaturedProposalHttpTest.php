<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Exceptions\CulturalFeaturedLimitException;
use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr008FeaturedProposalHttpTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $otherModerator;

    private User $regularUser;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    private EventWriter $writer;

    private EventLifecycle $lifecycle;

    private OccurrenceWriter $occurrenceWriter;

    private FeaturedProposalService $proposals;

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
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'CR008 kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR008 org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR008 org',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
        foreach ([$this->moderator, $this->otherModerator] as $user) {
            CulturalModeratorAuthorization::query()->updateOrCreate(
                ['user_id' => $user->id, 'organizer_id' => $this->organizer->id],
                [
                    'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                    'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                    'activated_at' => now(),
                    'removed_at' => null,
                ]
            );
        }

        $this->writer = app(EventWriter::class);
        $this->lifecycle = app(EventLifecycle::class);
        $this->occurrenceWriter = app(OccurrenceWriter::class);
        $this->proposals = app(FeaturedProposalService::class);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        CulturalOrganizerContext::set($this->otherModerator, $this->organizer->id);
    }

    public function test_moderator_can_propose_withdraw_and_resubmit(): void
    {
        $entry = $this->makeModeratorDraft('Predlog');

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '1'])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $entry->refresh();
        $this->assertFalse((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
        $this->assertTrue((bool) $entry->featured_proposal_desired);
        $this->assertSame($this->moderator->id, (int) $entry->featured_proposed_by);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal.withdraw', $entry))
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $entry->refresh();
        $this->assertNull($entry->featured_proposal_status);
        $this->assertSame('Nije predloženo', $entry->featuredProposalStatusLabel());

        $this->proposals->propose($entry->fresh(), $this->moderator, true);
        $this->proposals->reject($entry->fresh(), $this->editor);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '1'])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->fresh()->featured_proposal_status);
        $this->assertGreaterThanOrEqual(1, CulturalActivityRecord::query()->where('event_type', 'event.featured_proposal.submit')->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', 'event.featured_proposal.withdraw')->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', 'event.featured_proposal.reject')->count());
    }

    public function test_moderator_can_propose_unfeaturing_already_approved_featuring(): void
    {
        $entry = $this->makeModeratorDraft('Istaknut nacrt');
        $this->writer->updateContent($entry, $this->editor, ['featured' => true]);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '0'])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $entry->refresh();
        $this->assertTrue((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
        $this->assertFalse((bool) $entry->featured_proposal_desired);
    }

    public function test_editor_accept_and_reject_do_not_change_event_status(): void
    {
        $entry = $this->makeModeratorDraft('Odluka');
        $this->proposals->propose($entry, $this->moderator, true);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $entry), ['decision' => 'reject'])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $entry->refresh();
        $this->assertTrue($entry->isDraft());
        $this->assertFalse((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_REJECTED, $entry->featured_proposal_status);
        $this->assertSame($this->editor->id, (int) $entry->featured_decision_by);

        $this->proposals->propose($entry->fresh(), $this->moderator, true);
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $entry), ['decision' => 'accept'])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $entry->refresh();
        $this->assertTrue($entry->isDraft());
        $this->assertTrue((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->featured_proposal_status);
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', 'event.featured_proposal.accept')->count());
    }

    public function test_moderator_save_does_not_undo_editor_featuring(): void
    {
        $entry = $this->makeModeratorDraft('Sacuvaj');
        $this->writer->updateContent($entry, $this->editor, ['featured' => true]);

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-events.update', $entry), [
                'naslov' => 'Sacuvaj izmjena',
                'opis' => 'Opis',
                'category_id' => $this->category->id,
            ])
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $entry->refresh();
        $this->assertTrue((bool) $entry->featured);
        $this->assertSame('Sacuvaj izmjena', $entry->naslov);
    }

    public function test_unauthorized_featured_and_proposal_requests_are_rejected(): void
    {
        $entry = $this->makeModeratorDraft('Zabrana');

        $this->actingAs($this->moderator)
            ->put(route('cultural-moderator-events.update', $entry), [
                'naslov' => 'Hak',
                'featured' => '1',
            ])
            ->assertSessionHasErrors('featured');
        $this->assertFalse((bool) $entry->fresh()->featured);

        $this->actingAs($this->regularUser)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '1'])
            ->assertForbidden();

        $this->actingAs($this->moderator)
            ->post(route('cultural-event-entries.featured', $entry), ['featured' => '1'])
            ->assertForbidden();

        $this->actingAs($this->editor)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '1'])
            ->assertForbidden();
    }

    public function test_editor_can_feature_draft_without_public_display(): void
    {
        $response = $this->actingAs($this->editor)->post(
            route('cultural-event-entries.store'),
            $this->editorEventCreatePayload([
                'naslov' => 'Nacrt istaknut',
                'category_id' => $this->category->id,
                'featured' => '1',
                'editor_action' => 'draft',
            ], $this->editor)
        );

        $entry = CulturalEventEntry::query()->where('naslov', 'Nacrt istaknut')->firstOrFail();
        $response->assertRedirect(route('cultural-event-entries.edit', $entry));
        $this->assertTrue($entry->isDraft());
        $this->assertTrue((bool) $entry->featured);
        $this->assertSame(0, CulturalEventEntry::currentFeaturedAktuelniCount());

        $this->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertDontSee('Nacrt istaknut', false);
    }

    public function test_publishing_featured_event_shows_it_publicly_when_current(): void
    {
        $entry = $this->makeEditorReadyDraft('Objava istaknutog');
        $this->writer->updateContent($entry, $this->editor, ['featured' => true]);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.publish', $entry))
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);

        $this->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('Objava istaknutog', false);
    }

    public function test_limit_reached_publishes_and_queues_unless_explicitly_without_featuring(): void
    {
        $this->occupyThreePublicSlots();
        $entry = $this->makeEditorReadyDraft('Cetvrti');
        $this->writer->updateContent($entry, $this->editor, ['featured' => true]);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.publish', $entry))
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertFalse((bool) $entry->featured);
        $this->assertTrue($entry->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());

        $without = $this->makeEditorReadyDraft('Bez isticanja');
        $this->writer->updateContent($without, $this->editor, ['featured' => true]);
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.publish', $without), [
                'publish_without_featuring' => '1',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $without));

        $without->refresh();
        $this->assertTrue($without->isPublished());
        $this->assertFalse((bool) $without->featured);
        $this->assertFalse($without->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());
    }

    public function test_direct_create_publish_limit_publishes_and_queues(): void
    {
        $this->occupyThreePublicSlots();

        $payload = $this->editorEventCreatePayload([
            'naslov' => 'Direktni limit',
            'category_id' => $this->category->id,
            'featured' => '1',
            'editor_action' => 'publish',
            'occurrences' => [[
                'datum' => now()->addDays(6)->toDateString(),
                'cjelodnevno' => '1',
            ]],
        ], $this->editor);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.store'), $payload)
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'Direktni limit')->firstOrFail();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);
        $this->assertFalse($entry->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());
        $this->assertSame(1, CulturalEventEntry::query()->where('naslov', 'like', 'Zauzet %')->whereHas('featuredQueueEntry')->count());
    }

    public function test_cancel_on_limit_modal_is_client_side_and_create_form_keeps_fields(): void
    {
        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Odustani', false)
            ->assertSee('Objavi bez isticanja', false)
            ->assertDontSee('Trenutno su istaknuta tri događaja. Novi događaj možete objaviti bez isticanja ili odustati i osloboditi jedno mjesto.', false)
            ->getContent();

        $this->assertStringNotContainsString('data-kk-featured-limit-close', $html);
        $this->assertStringContainsString('Istakni događaj', $html);
    }

    public function test_returning_for_revision_does_not_cancel_proposal(): void
    {
        $entry = $this->makeModeratorReadyDraft('Dorada');
        $this->proposals->propose($entry, $this->moderator, true);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);
        $this->lifecycle->returnToDraft($entry->fresh(), $this->editor, 'Dopunite opis');

        $entry->refresh();
        $this->assertTrue($entry->isDraft());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
    }

    public function test_unresolved_proposal_requires_unified_approval_decision(): void
    {
        $entry = $this->makeModeratorReadyDraft('Bez odluke');
        $this->proposals->propose($entry, $this->moderator, true);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.approve', $entry))
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHasErrors('domain');

        $entry->refresh();
        $this->assertTrue($entry->isPendingApproval());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
        $this->assertNull($entry->featured_approved_at);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry), [
                'publish_without_featuring' => '1',
            ])
            ->assertRedirect(route('cultural-event-entries.index'));

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertFalse((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_REJECTED, $entry->featured_proposal_status);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured', $entry), ['featured' => '1'])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->assertTrue((bool) $entry->fresh()->featured);
    }

    public function test_moderator_pending_and_published_are_view_only_for_proposals(): void
    {
        $entry = $this->makeModeratorReadyDraft('Samo pregled');
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '1'])
            ->assertForbidden();

        $this->lifecycle->approve($entry->fresh(), $this->editor);
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Predlog isticanja', false)
            ->assertDontSee('Predloži isticanje', false);
    }

    public function test_occurrence_currency_change_releases_public_slot(): void
    {
        $featured = [];
        for ($i = 0; $i < 3; $i++) {
            $entry = $this->makePublishedAktuelni('Slot '.$i);
            $this->writer->updateContent($entry, $this->editor, ['featured' => true]);
            $featured[] = $entry->fresh();
        }
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());

        $occurrence = $featured[0]->occurrences()->firstOrFail();
        $occurrence->datum = now()->subDay()->toDateString();
        $occurrence->save();

        $this->assertSame(2, CulturalEventEntry::currentFeaturedAktuelniCount());
        $this->actingAs($this->regularUser)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertDontSee('Slot 0', false)
            ->assertSee('Slot 1', false)
            ->assertSee('Slot 2', false);

        $fourth = $this->makePublishedAktuelni('Novi slot');
        $this->writer->updateContent($fourth, $this->editor, ['featured' => true]);
        $this->assertTrue((bool) $fourth->fresh()->featured);
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());
    }

    public function test_moderator_create_and_lists_show_proposal_status(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Predloži isticanje', false);

        $entry = $this->makeModeratorDraft('Lista');
        $this->proposals->propose($entry, $this->moderator, true);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.index'))
            ->assertOk()
            ->assertSee('Čeka odluku', false)
            ->assertSee('Isticanje', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Prihvati predlog', false)
            ->assertSee('Odbij predlog', false);
    }

    public function test_accept_on_published_respects_limit_without_clearing_others(): void
    {
        $this->occupyThreePublicSlots();
        $entry = $this->makeModeratorReadyDraft('Kasno prihvatanje');
        $this->proposals->propose($entry, $this->moderator, true);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);
        $this->lifecycle->approve($entry->fresh(), $this->editor, false, true);

        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->fresh()->featured_proposal_status);

        $this->assertFalse((bool) $entry->fresh()->featured);
        $this->assertTrue($entry->fresh()->isQueuedForFeaturing());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->fresh()->featured_proposal_status);
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());
    }

    public function test_publish_with_full_limit_queues_instead_of_throwing(): void
    {
        $this->occupyThreePublicSlots();
        $entry = $this->makeEditorReadyDraft('Poruka');
        $this->writer->updateContent($entry, $this->editor, ['featured' => true]);

        $this->lifecycle->publishDirectly($entry->fresh(), $this->editor);

        $this->assertTrue($entry->fresh()->isPublished());
        $this->assertFalse((bool) $entry->fresh()->featured);
        $this->assertTrue($entry->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());
    }

    private function occupyThreePublicSlots(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $entry = $this->makePublishedAktuelni('Zauzet '.$i);
            $this->writer->updateContent($entry, $this->editor, ['featured' => true]);
        }
    }

    private function makePublishedAktuelni(string $naslov): CulturalEventEntry
    {
        $entry = $this->makeEditorReadyDraft($naslov);
        $this->lifecycle->publishDirectly($entry, $this->editor);

        return $entry->fresh();
    }

    private function makeEditorReadyDraft(string $naslov): CulturalEventEntry
    {
        $entry = $this->writer->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
        ]);
        $this->occurrenceWriter->create($entry, [
            'datum' => now()->addDays(7)->toDateString(),
            'cjelodnevno' => true,
        ]);

        return $entry->fresh();
    }

    private function makeModeratorDraft(string $naslov): CulturalEventEntry
    {
        return $this->writer->createDraft($this->moderator, [
            'naslov' => $naslov,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
    }

    private function makeModeratorReadyDraft(string $naslov): CulturalEventEntry
    {
        $entry = $this->makeModeratorDraft($naslov);
        $this->occurrenceWriter->create($entry, [
            'datum' => now()->addDays(7)->toDateString(),
            'cjelodnevno' => true,
        ]);

        return $entry->fresh();
    }
}
