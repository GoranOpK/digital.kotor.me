<?php

namespace Tests\Feature;

use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalModeratorRequest;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\CulturalEditorPendingInbox;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr011EditorPendingInboxTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regularUser;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->assertSame(
            'opstinakotor_digital_testing',
            DB::connection()->getDatabaseName(),
            'CR-011 tests must run only against the isolated local testing database.'
        );

        $korisnikId = Role::where('name', 'korisnik')->firstOrFail()->id;

        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);

        $this->organizer = $this->makeOrganizer('CR011 Org');
        $this->grantModerator($this->moderator, $this->organizer);
    }

    public function test_empty_inbox_hides_indicator_for_editor(): void
    {
        $html = $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('>Urednički portal<', $html);
        $this->assertStringNotContainsString('data-kk-pending-total=', $html);
        $this->assertSame(0, app(CulturalEditorPendingInbox::class)->snapshot()['total']);
    }

    public function test_six_categories_count_only_editor_action_statuses(): void
    {
        $this->makeEntry('Pending event', CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);
        $this->makeEntry('Draft event', CulturalEventEntry::STATUS_DRAFT, $this->organizer->id);
        $this->makeManifestation('Pending MF', CulturalManifestation::STATUS_PENDING_APPROVAL);
        $this->makeManifestation('Returned MF', CulturalManifestation::STATUS_RETURNED_FOR_REVISION);
        $this->makeOrgCreationRequest(CulturalOrganizerCreationRequest::STATUS_SUBMITTED, 'Submitted Org Req');
        $this->makeOrgCreationRequest(CulturalOrganizerCreationRequest::STATUS_AWAITING_MODERATOR_ELIGIBILITY, 'Awaiting Org Req');
        $this->makeOrgCreationRequest(CulturalOrganizerCreationRequest::STATUS_APPROVED, 'Approved Org Req');
        $this->makeModeratorRequest(CulturalModeratorRequest::STATUS_SUBMITTED);
        $this->makeModeratorRequest(CulturalModeratorRequest::STATUS_AWAITING_MODERATOR_ELIGIBILITY);
        $published = $this->makeEntry('Published for proposal', CulturalEventEntry::STATUS_PUBLISHED, $this->organizer->id);
        $this->makeChangeProposal($published, CulturalEventChangeProposal::STATUS_PENDING_REVIEW);
        $draftProposalEvent = $this->makeEntry('Draft proposal event', CulturalEventEntry::STATUS_PUBLISHED, $this->organizer->id);
        $this->makeChangeProposal($draftProposalEvent, CulturalEventChangeProposal::STATUS_DRAFT);

        $featuredDraft = $this->makeEntry('Featured draft', CulturalEventEntry::STATUS_DRAFT, $this->organizer->id);
        $this->markFeaturedPending($featuredDraft);
        $featuredPendingApproval = $this->makeEntry('Featured pending approval', CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);
        $this->markFeaturedPending($featuredPendingApproval);
        $featuredPublished = $this->makeEntry('Featured published', CulturalEventEntry::STATUS_PUBLISHED, $this->organizer->id);
        $this->markFeaturedPending($featuredPublished);
        $featuredCancelled = $this->makeEntry('Featured cancelled', CulturalEventEntry::STATUS_CANCELLED, $this->organizer->id);
        $this->markFeaturedPending($featuredCancelled);
        $accepted = $this->makeEntry('Featured accepted', CulturalEventEntry::STATUS_DRAFT, $this->organizer->id);
        $accepted->update(['featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED]);

        $snapshot = app(CulturalEditorPendingInbox::class)->snapshot();
        $byId = collect($snapshot['categories'])->keyBy('id');

        $this->assertSame(2, $byId[CulturalEditorPendingInbox::CATEGORY_EVENTS]['count']);
        $this->assertSame(1, $byId[CulturalEditorPendingInbox::CATEGORY_MANIFESTATIONS]['count']);
        $this->assertSame(1, $byId[CulturalEditorPendingInbox::CATEGORY_ORGANIZER_REQUESTS]['count']);
        $this->assertSame(1, $byId[CulturalEditorPendingInbox::CATEGORY_MODERATOR_REQUESTS]['count']);
        $this->assertSame(1, $byId[CulturalEditorPendingInbox::CATEGORY_CHANGE_PROPOSALS]['count']);
        $this->assertSame(3, $byId[CulturalEditorPendingInbox::CATEGORY_FEATURED_PROPOSALS]['count']);
        $this->assertSame(9, $snapshot['total']);
        $this->assertCount(6, $snapshot['visible']);
    }

    public function test_same_event_waiting_approval_and_featuring_counts_as_two(): void
    {
        $entry = $this->makeEntry('Dual wait', CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);
        $this->markFeaturedPending($entry);

        $snapshot = app(CulturalEditorPendingInbox::class)->snapshot();
        $byId = collect($snapshot['categories'])->keyBy('id');

        $this->assertSame(1, $byId[CulturalEditorPendingInbox::CATEGORY_EVENTS]['count']);
        $this->assertSame(1, $byId[CulturalEditorPendingInbox::CATEGORY_FEATURED_PROPOSALS]['count']);
        $this->assertSame(2, $snapshot['total']);
    }

    public function test_editor_action_updates_count_on_next_page_load(): void
    {
        $entry = $this->makeEntry('Reject featuring', CulturalEventEntry::STATUS_DRAFT, $this->organizer->id);
        $this->markFeaturedPending($entry);

        $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('data-kk-pending-total="1"', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $entry), [
                'decision' => 'reject',
            ])
            ->assertRedirect();

        $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertDontSee('data-kk-pending-total=', false);
    }

    public function test_indicator_dashboard_and_filtered_lists_share_the_same_counts(): void
    {
        $pendingEvent = $this->makeEntry('List pending event', CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);
        $this->makeEntry('List draft event', CulturalEventEntry::STATUS_DRAFT, $this->organizer->id);
        $pendingMf = $this->makeManifestation('List pending MF', CulturalManifestation::STATUS_PENDING_APPROVAL);
        $this->makeManifestation('List draft MF', CulturalManifestation::STATUS_DRAFT);
        $orgRequest = $this->makeOrgCreationRequest(CulturalOrganizerCreationRequest::STATUS_SUBMITTED, 'List Org Request');
        $this->makeOrgCreationRequest(CulturalOrganizerCreationRequest::STATUS_REJECTED, 'Rejected Org Request');
        $modRequest = $this->makeModeratorRequest(CulturalModeratorRequest::STATUS_SUBMITTED);
        $published = $this->makeEntry('List published proposal', CulturalEventEntry::STATUS_PUBLISHED, $this->organizer->id);
        $this->makeChangeProposal($published, CulturalEventChangeProposal::STATUS_PENDING_REVIEW);
        $featured = $this->makeEntry('List featured pending', CulturalEventEntry::STATUS_DRAFT, $this->organizer->id);
        $this->markFeaturedPending($featured);

        $inbox = app(CulturalEditorPendingInbox::class);
        $snapshot = $inbox->snapshot();
        $cards = collect($inbox->dashboardCards())->keyBy('id');

        $this->assertSame(6, $snapshot['total']);
        $this->assertSame($snapshot['total'], $cards['DU-01']['count'] + $cards['DU-02']['count'] + $cards['DU-04']['count'] + $cards['DU-05']['count'] + $cards['DU-06']['count'] + $cards['DU-07']['count']);

        $dashboard = $this->actingAs($this->editor)
            ->get(route('cultural-editorial-dashboard.index'))
            ->assertOk();
        $dashboard->assertViewHas('cards', function (array $viewCards) use ($cards): bool {
            $byId = collect($viewCards)->keyBy('id');

            return (int) $byId['DU-01']['count'] === (int) $cards['DU-01']['count']
                && (int) $byId['DU-06']['count'] === 1
                && (int) $byId['DU-07']['count'] === 1;
        });

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', ['status' => CulturalEventEntry::STATUS_PENDING_APPROVAL]))
            ->assertOk()
            ->assertSee($pendingEvent->naslov, false)
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 1);

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.index', ['status' => CulturalManifestation::STATUS_PENDING_APPROVAL]))
            ->assertOk()
            ->assertSee($pendingMf->naziv, false)
            ->assertViewHas('manifestations', fn ($manifestations) => $manifestations->total() === 1);

        $this->actingAs($this->editor)
            ->get(route('cultural-organizer-creation-requests.index', ['status' => CulturalOrganizerCreationRequest::STATUS_SUBMITTED]))
            ->assertOk()
            ->assertSee($orgRequest->proposed_naziv, false)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1);

        $this->actingAs($this->editor)
            ->get(route('cultural-moderator-requests.index', ['status' => CulturalModeratorRequest::STATUS_SUBMITTED]))
            ->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-change-proposals.index', ['proposal_status' => CulturalEventChangeProposal::STATUS_PENDING_REVIEW]))
            ->assertOk()
            ->assertSee($published->naslov, false)
            ->assertViewHas('proposals', fn ($proposals) => $proposals->total() === 1);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', ['featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_PENDING]))
            ->assertOk()
            ->assertSee($featured->naslov, false)
            ->assertSee('Čeka odluku', false)
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 1);

        $this->assertSame($modRequest->id, CulturalModeratorRequest::query()->where('status', CulturalModeratorRequest::STATUS_SUBMITTED)->value('id'));
    }

    public function test_filtered_list_total_matches_count_beyond_pagination(): void
    {
        for ($i = 1; $i <= 21; $i++) {
            $this->makeEntry('Paged pending '.$i, CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);
        }

        $this->assertSame(21, app(CulturalEditorPendingInbox::class)->countEventsPendingApproval());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', ['status' => CulturalEventEntry::STATUS_PENDING_APPROVAL]))
            ->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 21 && $entries->count() === 20);
    }

    public function test_pending_review_list_excludes_proposals_whose_event_is_not_published(): void
    {
        $published = $this->makeEntry('Published pending proposal', CulturalEventEntry::STATUS_PUBLISHED, $this->organizer->id);
        $this->makeChangeProposal($published, CulturalEventChangeProposal::STATUS_PENDING_REVIEW);

        $cancelled = $this->makeEntry('Cancelled leftover proposal', CulturalEventEntry::STATUS_CANCELLED, $this->organizer->id);
        $this->makeChangeProposal($cancelled, CulturalEventChangeProposal::STATUS_PENDING_REVIEW);

        $this->assertSame(1, app(CulturalEditorPendingInbox::class)->countChangeProposals());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-change-proposals.index', [
                'proposal_status' => CulturalEventChangeProposal::STATUS_PENDING_REVIEW,
            ]))
            ->assertOk()
            ->assertSee($published->naslov, false)
            ->assertDontSee($cancelled->naslov, false)
            ->assertViewHas('proposals', fn ($proposals) => $proposals->total() === 1);
    }

    public function test_editor_sees_indicator_on_public_and_editorial_desktop_and_mobile_nav(): void
    {
        $this->makeEntry('Nav pending', CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);

        $publicHtml = $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-kk-nav="bridge-editorial"', $publicHtml);
        $this->assertStringContainsString('>Urednički portal<', $publicHtml);
        $this->assertGreaterThanOrEqual(2, substr_count($publicHtml, 'data-kk-pending-total="1"'));
        $this->assertStringContainsString('data-kk-pending-inbox="desktop"', $publicHtml);
        $this->assertStringContainsString('data-kk-pending-inbox="mobile"', $publicHtml);
        $this->assertStringContainsString('Događaji na odobrenju', $publicHtml);
        $this->assertStringContainsString('kk-editor-pending-category-arrow', $publicHtml);
        $this->assertStringNotContainsString('Manifestacije na odobrenju', $publicHtml);

        $editorialHtml = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-kk-nav="kontrolna-tabla"', $editorialHtml);
        $this->assertStringContainsString('>Kontrolna tabla<', $editorialHtml);
        $this->assertGreaterThanOrEqual(2, substr_count($editorialHtml, 'data-kk-pending-total="1"'));
        $this->assertStringContainsString(route('cultural-event-entries.index', [
            'status' => CulturalEventEntry::STATUS_PENDING_APPROVAL,
        ]), $editorialHtml);
    }

    public function test_other_users_do_not_see_indicator_or_run_inbox_queries(): void
    {
        $this->makeEntry('Hidden pending', CulturalEventEntry::STATUS_PENDING_APPROVAL, $this->organizer->id);
        $this->makeOrgCreationRequest(CulturalOrganizerCreationRequest::STATUS_SUBMITTED, 'Hidden Org Req');

        foreach ([$this->regularUser, $this->moderator] as $user) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $html = $this->actingAs($user)
                ->get(route('cultural-calendar.index'))
                ->assertOk()
                ->getContent();

            $this->assertStringNotContainsString('data-kk-pending-total=', $html);
            $this->assertStringNotContainsString('data-kk-pending-inbox="', $html);

            $inboxQueries = collect(DB::getQueryLog())->filter(function (array $query): bool {
                $sql = strtolower($query['query']);

                return str_contains($sql, 'count(*)')
                    && (
                        str_contains($sql, 'featured_proposal_status')
                        || str_contains($sql, 'cultural_organizer_creation_requests')
                        || str_contains($sql, 'cultural_moderator_requests')
                        || str_contains($sql, 'cultural_event_change_proposals')
                    );
            });

            $this->assertCount(0, $inboxQueries, 'Non-editor must not run CR-011 inbox count queries.');
            DB::disableQueryLog();
        }

        $guestHtml = $this->get(route('cultural-calendar.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('data-kk-pending-total=', $guestHtml);
    }

    public function test_moderator_and_regular_user_cannot_open_editor_dashboard(): void
    {
        $this->actingAs($this->moderator)
            ->get(route('cultural-editorial-dashboard.index'))
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->get(route('cultural-editorial-dashboard.index'))
            ->assertForbidden();
    }

    private function makeEntry(string $naslov, string $status, ?int $organizerId = null): CulturalEventEntry
    {
        return CulturalEventEntry::create([
            'naslov' => $naslov,
            'status' => $status,
            'organizer_id' => $organizerId,
            'created_by' => $this->editor->id,
            'last_modified_by' => $this->editor->id,
        ]);
    }

    private function markFeaturedPending(CulturalEventEntry $entry): void
    {
        $entry->update([
            'featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_PENDING,
            'featured_proposal_desired' => true,
            'featured_proposed_by' => $this->moderator->id,
            'featured_proposed_at' => now(),
        ]);
    }

    private function makeManifestation(string $naziv, string $status): CulturalManifestation
    {
        return CulturalManifestation::create([
            'naziv' => $naziv,
            'status' => $status,
            'organizer_id' => $this->organizer->id,
            'created_by' => $this->editor->id,
            'last_modified_by' => $this->editor->id,
        ]);
    }

    private function makeChangeProposal(CulturalEventEntry $entry, string $status): CulturalEventChangeProposal
    {
        return CulturalEventChangeProposal::create([
            'event_entry_id' => $entry->id,
            'organizer_id' => $entry->organizer_id,
            'created_by' => $this->moderator->id,
            'last_modified_by' => $this->moderator->id,
            'status' => $status,
            'proposed_naslov' => $entry->naslov.' izmjena',
            'last_submitted_at' => $status === CulturalEventChangeProposal::STATUS_PENDING_REVIEW ? now() : null,
            'active_for_event_id' => in_array($status, CulturalEventChangeProposal::ACTIVE_STATUSES, true) ? $entry->id : null,
        ]);
    }

    private function makeOrganizer(string $naziv): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $naziv,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $naziv,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }

    private function grantModerator(User $user, CulturalOrganizer $organizer): void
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

    private function makeOrgCreationRequest(string $status, string $naziv): CulturalOrganizerCreationRequest
    {
        return CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->regularUser->id,
            'proposed_moderator_user_id' => $this->regularUser->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $naziv,
            'status' => $status,
            'decision_user_id' => in_array($status, [
                CulturalOrganizerCreationRequest::STATUS_SUBMITTED,
                CulturalOrganizerCreationRequest::STATUS_AWAITING_MODERATOR_ELIGIBILITY,
            ], true) ? null : $this->editor->id,
            'decision_at' => in_array($status, [
                CulturalOrganizerCreationRequest::STATUS_SUBMITTED,
                CulturalOrganizerCreationRequest::STATUS_AWAITING_MODERATOR_ELIGIBILITY,
            ], true) ? null : now(),
        ]);
    }

    private function makeModeratorRequest(string $status): CulturalModeratorRequest
    {
        $target = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);

        return CulturalModeratorRequest::create([
            'organizer_id' => $this->organizer->id,
            'submitter_user_id' => $this->moderator->id,
            'target_user_id' => $target->id,
            'type' => CulturalModeratorRequest::TYPE_ADD,
            'status' => $status,
            'decision_user_id' => $status === CulturalModeratorRequest::STATUS_SUBMITTED ? null : $this->editor->id,
            'decision_at' => $status === CulturalModeratorRequest::STATUS_SUBMITTED ? null : now(),
        ]);
    }
}
