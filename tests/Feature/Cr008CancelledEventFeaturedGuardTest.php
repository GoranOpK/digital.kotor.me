<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalEditorPendingInbox;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr008CancelledEventFeaturedGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());

        $korisnikId = Role::where('name', 'korisnik')->firstOrFail()->id;
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'CR008 otkazan kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR008 otkazan org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR008 otkazan org',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $this->moderator->id,
            'organizer_id' => $this->organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
    }

    public function test_cancelled_event_hides_featured_proposal_decision_and_keeps_history(): void
    {
        $entry = $this->publishedPendingProposal('Skrivena odluka');
        app(EventLifecycle::class)->cancel($entry->fresh(), $this->editor, 'Otkaz');

        $entry->refresh();
        $this->assertTrue($entry->isCancelled());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
        $this->assertFalse((bool) $entry->featured);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('istorijski zapis', false)
            ->assertDontSee('Prihvati predlog', false)
            ->assertDontSee('Odbij predlog', false);
    }

    public function test_direct_http_cannot_accept_or_reject_cancelled_proposal(): void
    {
        $entry = $this->publishedPendingProposal('HTTP odluka');
        app(EventLifecycle::class)->cancel($entry->fresh(), $this->editor, 'Otkaz');
        $before = $this->snapshot($entry);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.featured-proposal.decision', $entry), ['decision' => 'accept'])
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertUnchangedProposal($entry, $before);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.featured-proposal.decision', $entry), ['decision' => 'reject'])
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertUnchangedProposal($entry, $before);
    }

    public function test_domain_rejects_accept_and_reject_on_cancelled_event_without_writes(): void
    {
        $entry = $this->publishedPendingProposal('Domenska odluka');
        app(EventLifecycle::class)->cancel($entry->fresh(), $this->editor, 'Otkaz');
        $before = $this->snapshot($entry);
        $service = app(FeaturedProposalService::class);

        try {
            $service->accept($entry->fresh(), $this->editor);
            $this->fail('Expected cancelled accept to be rejected.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(
                'Odluka o predlogu isticanja nije dostupna za otkazan događaj.',
                $e->getMessage()
            );
        }
        $this->assertUnchangedProposal($entry, $before);

        try {
            $service->reject($entry->fresh(), $this->editor);
            $this->fail('Expected cancelled reject to be rejected.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(
                'Odluka o predlogu isticanja nije dostupna za otkazan događaj.',
                $e->getMessage()
            );
        }
        $this->assertUnchangedProposal($entry, $before);
    }

    public function test_direct_featuring_of_cancelled_event_is_rejected_without_writes(): void
    {
        $entry = $this->publishedEvent('Direktno isticanje');
        app(EventLifecycle::class)->cancel($entry->fresh(), $this->editor, 'Otkaz');
        $before = $this->snapshot($entry);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.featured', $entry), ['featured' => '1'])
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertUnchangedProposal($entry, $before);

        try {
            app(EventWriter::class)->updateContent($entry->fresh(), $this->editor, ['featured' => true]);
            $this->fail('Expected cancelled featuring to be rejected.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('Otkazan', $e->getMessage());
        }
        $this->assertUnchangedProposal($entry, $before);
    }

    public function test_moderator_cannot_propose_or_withdraw_on_cancelled_event(): void
    {
        $entry = $this->publishedPendingProposal('Moderatorski predlog');
        app(EventLifecycle::class)->cancel($entry->fresh(), $this->editor, 'Otkaz');
        $before = $this->snapshot($entry);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal', $entry), ['desired' => '1'])
            ->assertForbidden();
        $this->assertUnchangedProposal($entry, $before);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.featured-proposal.withdraw', $entry))
            ->assertForbidden();
        $this->assertUnchangedProposal($entry, $before);

        try {
            app(FeaturedProposalService::class)->propose($entry->fresh(), $this->moderator, true);
            $this->fail('Expected cancelled propose to be rejected.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('samo na nacrtu', $e->getMessage());
        }
        $this->assertUnchangedProposal($entry, $before);

        try {
            app(FeaturedProposalService::class)->withdraw($entry->fresh(), $this->moderator);
            $this->fail('Expected cancelled withdraw to be rejected.');
        } catch (CulturalEventDomainException $e) {
            $this->assertStringContainsString('samo na nacrtu', $e->getMessage());
        }
        $this->assertUnchangedProposal($entry, $before);
    }

    public function test_inbox_and_filtered_list_exclude_cancelled_pending_proposal(): void
    {
        $live = $this->publishedPendingProposal('Zivi predlog');
        $cancelled = $this->publishedPendingProposal('Otkazani predlog');
        app(EventLifecycle::class)->cancel($cancelled->fresh(), $this->editor, 'Otkaz');

        $this->assertSame(1, app(CulturalEditorPendingInbox::class)->countFeaturedProposals());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', [
                'featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_PENDING,
            ]))
            ->assertOk()
            ->assertSee($live->naslov, false)
            ->assertDontSee($cancelled->naslov, false)
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 1);

        $cancelled->refresh();
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $cancelled->featured_proposal_status);
    }

    public function test_other_statuses_keep_existing_featured_proposal_decisions(): void
    {
        $draft = $this->moderatorReadyDraft('Nacrt odluka');
        app(FeaturedProposalService::class)->propose($draft, $this->moderator, true);
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $draft), ['decision' => 'accept'])
            ->assertRedirect(route('cultural-event-entries.edit', $draft));
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $draft->fresh()->featured_proposal_status);
        $this->assertTrue((bool) $draft->fresh()->featured);

        $pending = $this->moderatorReadyDraft('Na odobrenju odluka');
        app(FeaturedProposalService::class)->propose($pending, $this->moderator, true);
        app(EventLifecycle::class)->submitForApproval($pending->fresh(), $this->moderator);
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $pending))
            ->post(route('cultural-event-entries.featured-proposal.decision', $pending), ['decision' => 'reject'])
            ->assertRedirect(route('cultural-event-entries.edit', $pending))
            ->assertSessionHasErrors('domain');
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $pending->fresh()->featured_proposal_status);
        $this->assertTrue($pending->fresh()->isPendingApproval());

        $published = $this->publishedPendingProposal('Objavljen odluka');
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $published), ['decision' => 'accept'])
            ->assertRedirect(route('cultural-event-entries.edit', $published));
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $published->fresh()->featured_proposal_status);
        $this->assertTrue((bool) $published->fresh()->featured);
        $this->assertTrue($published->fresh()->isPublished());
    }

    /**
     * @return array{status: string, featured: bool, proposal: ?string, desired: mixed, activity: int}
     */
    private function snapshot(CulturalEventEntry $entry): array
    {
        $fresh = $entry->fresh();

        return [
            'status' => $fresh->status,
            'featured' => (bool) $fresh->featured,
            'proposal' => $fresh->featured_proposal_status,
            'desired' => $fresh->featured_proposal_desired,
            'activity' => CulturalActivityRecord::query()->count(),
        ];
    }

    /**
     * @param  array{status: string, featured: bool, proposal: ?string, desired: mixed, activity: int}  $before
     */
    private function assertUnchangedProposal(CulturalEventEntry $entry, array $before): void
    {
        $fresh = $entry->fresh();
        $this->assertSame($before['status'], $fresh->status);
        $this->assertSame($before['featured'], (bool) $fresh->featured);
        $this->assertSame($before['proposal'], $fresh->featured_proposal_status);
        $this->assertEquals($before['desired'], $fresh->featured_proposal_desired);
        $this->assertSame($before['activity'], CulturalActivityRecord::query()->count());
        $this->assertTrue($fresh->isCancelled());
    }

    private function publishedPendingProposal(string $naslov): CulturalEventEntry
    {
        $entry = $this->moderatorReadyDraft($naslov);
        app(FeaturedProposalService::class)->propose($entry, $this->moderator, true);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), $this->moderator);
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor, true);
        $published = $entry->fresh();
        $published->featured_proposal_status = CulturalEventEntry::FEATURED_PROPOSAL_PENDING;
        $published->featured_proposal_desired = true;
        $published->featured_proposed_by = $this->moderator->id;
        $published->featured_proposed_at = now();
        $published->featured_decision_by = null;
        $published->featured_decision_at = null;
        $published->save();

        return $published->fresh();
    }

    private function publishedEvent(string $naslov): CulturalEventEntry
    {
        $entry = $this->moderatorReadyDraft($naslov);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), $this->moderator);
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor);

        return $entry->fresh();
    }

    private function moderatorReadyDraft(string $naslov): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(8)->toDateString(),
            'cjelodnevno' => true,
        ]);

        return $entry->fresh();
    }
}
