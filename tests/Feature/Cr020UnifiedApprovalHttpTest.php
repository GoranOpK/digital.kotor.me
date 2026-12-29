<?php

namespace Tests\Feature;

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
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr020UnifiedApprovalHttpTest extends TestCase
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
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'CR020 unified',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR020 unified org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR020 unified org',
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
        $this->proposals = app(FeaturedProposalService::class);
    }

    public function test_pending_review_and_list_show_unified_actions_when_proposal_is_open(): void
    {
        $entry = $this->makePendingWithProposal('Objedinjeno UI');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Odobri sa isticanjem', false)
            ->assertSee('Odobri bez isticanja', false)
            ->assertSee('Vrati na doradu', false)
            ->assertDontSee('Prihvati predlog', false)
            ->assertDontSee('Objavi bez isticanja', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index'))
            ->assertOk()
            ->assertSee('Odobri sa isticanjem', false)
            ->assertSee('Odobri bez isticanja', false)
            ->assertSee(route('cultural-event-entries.approve', $entry), false);
    }

    public function test_pending_without_proposal_keeps_existing_approve_actions(): void
    {
        $entry = $this->makePending('Bez predloga');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Odobri', false)
            ->assertSee('Objavi bez isticanja', false)
            ->assertDontSee('Odobri sa isticanjem', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry))
            ->assertRedirect(route('cultural-event-entries.index'));

        $this->assertTrue($entry->fresh()->isPublished());
    }

    public function test_approve_with_featuring_accepts_proposal_publishes_and_ranks(): void
    {
        $featured = $this->occupyThreeLaterSlots();
        $entry = $this->makePendingWithProposal('Raniji moderator', now()->addDay()->toDateString(), '20:00');

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry), [
                'approve_with_featuring' => '1',
            ])
            ->assertRedirect(route('cultural-event-entries.index'))
            ->assertSessionHas('status', 'Događaj je odobren, objavljen i istaknut.');

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);
        $this->assertSame('Istaknut', $entry->featuredDisplayLabel());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->featured_proposal_status);
        $this->assertNotNull($entry->featured_approved_at);
        $this->assertSame($this->editor->id, (int) $entry->featured_approved_by);
        $this->assertTrue($featured[2]->fresh()->isQueuedForFeaturing());
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertSame(1, CulturalActivityRecord::query()
            ->where('target_id', $entry->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_24)['type'])
            ->count());
        $this->assertSame(1, CulturalActivityRecord::query()
            ->where('target_id', $entry->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_05)['type'])
            ->count());
    }

    public function test_approve_with_featuring_queues_later_candidate_when_limit_is_full(): void
    {
        $this->occupyThreeEarlierSlots();
        $entry = $this->makePendingWithProposal('Kasniji moderator', now()->addDays(30)->toDateString());

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry), [
                'approve_with_featuring' => '1',
            ])
            ->assertRedirect(route('cultural-event-entries.index'))
            ->assertSessionHas('status', 'Događaj je odobren, objavljen i stavljen na čekanje za isticanje.');

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertFalse((bool) $entry->featured);
        $this->assertTrue($entry->isQueuedForFeaturing());
        $this->assertSame('Na čekanju', $entry->featuredDisplayLabel());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->featured_proposal_status);
        $this->assertNotNull($entry->featured_approved_at);
    }

    public function test_approve_without_featuring_rejects_proposal_and_publishes(): void
    {
        $entry = $this->makePendingWithProposal('Bez isticanja');

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry), [
                'publish_without_featuring' => '1',
            ])
            ->assertRedirect(route('cultural-event-entries.index'))
            ->assertSessionHas('status', 'Događaj je odobren i objavljen bez isticanja.');

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertFalse((bool) $entry->featured);
        $this->assertFalse($entry->isQueuedForFeaturing());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_REJECTED, $entry->featured_proposal_status);
        $this->assertNull($entry->featured_approved_at);
        $this->assertSame(1, CulturalActivityRecord::query()
            ->where('target_id', $entry->id)
            ->where('event_type', CulturalActivityCatalog::row(CulturalActivityCatalog::EV_25)['type'])
            ->count());
    }

    public function test_plain_approve_cannot_bypass_open_proposal(): void
    {
        $entry = $this->makePendingWithProposal('Zaobilaženje');

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.index'))
            ->post(route('cultural-event-entries.approve', $entry))
            ->assertRedirect(route('cultural-event-entries.index'))
            ->assertSessionHasErrors('domain');

        $entry->refresh();
        $this->assertTrue($entry->isPendingApproval());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
        $this->assertNull($entry->featured_decision_at);
        $this->assertNull($entry->featured_approved_at);
    }

    public function test_failed_publish_does_not_leave_partial_featuring_decision(): void
    {
        $entry = $this->makePendingWithProposal('Neuspjela objava');
        $this->category->update(['status' => CulturalCategory::STATUS_INACTIVE]);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.approve', $entry), [
                'approve_with_featuring' => '1',
            ])
            ->assertSessionHasErrors('domain');

        $entry->refresh();
        $this->assertTrue($entry->isPendingApproval());
        $this->assertFalse((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
        $this->assertNull($entry->featured_decision_at);
        $this->assertNull($entry->featured_approved_at);
        $this->assertSame(0, CulturalActivityRecord::query()
            ->where('target_id', $entry->id)
            ->whereIn('event_type', [
                CulturalActivityCatalog::row(CulturalActivityCatalog::EV_24)['type'],
                CulturalActivityCatalog::row(CulturalActivityCatalog::EV_05)['type'],
                CulturalActivityCatalog::row(CulturalActivityCatalog::EV_07)['type'],
            ])
            ->count());
    }

    public function test_return_to_draft_keeps_pending_proposal(): void
    {
        $entry = $this->makePendingWithProposal('Dorada predloga');

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.return', $entry), [
                'return_reason' => 'Dopunite opis',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $entry->refresh();
        $this->assertTrue($entry->isDraft());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
    }

    public function test_published_event_keeps_subsequent_proposal_decision(): void
    {
        $entry = $this->makePending('Naknadno');
        $this->lifecycle->approve($entry->fresh(), $this->editor);
        $entry->refresh();
        $entry->featured_proposal_status = CulturalEventEntry::FEATURED_PROPOSAL_PENDING;
        $entry->featured_proposal_desired = true;
        $entry->featured_proposed_by = $this->moderator->id;
        $entry->featured_proposed_at = now();
        $entry->save();

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Prihvati predlog', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.featured-proposal.decision', $entry), [
                'decision' => 'accept',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $entry->refresh();
        $this->assertTrue($entry->isPublished());
        $this->assertTrue((bool) $entry->featured);
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->featured_proposal_status);
    }

    public function test_expired_pending_keeps_cr012_reject_without_unified_approve(): void
    {
        $entry = $this->makePendingWithProposal('Isteklo');
        $entry->occurrences()->firstOrFail()->update([
            'datum' => now()->subDays(2)->toDateString(),
        ]);
        $entry->refresh();

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Odbij događaj', false)
            ->assertDontSee('Odobri sa isticanjem', false)
            ->assertDontSee('Odobri bez isticanja', false)
            ->getContent();

        $this->assertStringNotContainsString('>Odobri<', $html);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.approve', $entry), [
                'approve_with_featuring' => '1',
            ])
            ->assertSessionHasErrors('domain');

        $entry->refresh();
        $this->assertTrue($entry->isPendingApproval());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
    }

    public function test_moderator_and_ordinary_user_cannot_unified_approve(): void
    {
        $entry = $this->makePendingWithProposal('Zabranjeno odobrenje');

        $this->actingAs($this->moderator)
            ->post(route('cultural-event-entries.approve', $entry), [
                'approve_with_featuring' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->post(route('cultural-event-entries.approve', $entry), [
                'approve_with_featuring' => '1',
            ])
            ->assertForbidden();

        $this->assertTrue($entry->fresh()->isPendingApproval());
        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->fresh()->featured_proposal_status);
    }

    /**
     * @return list<CulturalEventEntry>
     */
    private function occupyThreeLaterSlots(): array
    {
        $featured = [];
        for ($i = 0; $i < 3; $i++) {
            $entry = $this->makeEditorPublishedFeatured('Kasniji slot '.$i, now()->addDays(20 + $i)->toDateString());
            $featured[] = $entry;
        }

        return $featured;
    }

    private function occupyThreeEarlierSlots(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->makeEditorPublishedFeatured('Raniji slot '.$i, now()->addDays(2 + $i)->toDateString());
        }
    }

    private function makeEditorPublishedFeatured(string $naslov, string $datum): CulturalEventEntry
    {
        $entry = $this->writer->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'featured' => true,
        ]);
        $this->occurrenceWriter->create($entry, [
            'datum' => $datum,
            'cjelodnevno' => true,
        ]);
        $this->lifecycle->publishDirectly($entry->fresh(), $this->editor);

        return $entry->fresh();
    }

    private function makePending(string $naslov, ?string $datum = null): CulturalEventEntry
    {
        $entry = $this->writer->createDraft($this->moderator, [
            'naslov' => $naslov,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        $payload = [
            'datum' => $datum ?? now()->addDays(7)->toDateString(),
            'cjelodnevno' => true,
        ];
        $this->occurrenceWriter->create($entry, $payload);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);

        return $entry->fresh();
    }

    private function makePendingWithProposal(string $naslov, ?string $datum = null, ?string $vrijemeOd = null): CulturalEventEntry
    {
        $entry = $this->writer->createDraft($this->moderator, [
            'naslov' => $naslov,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        $payload = [
            'datum' => $datum ?? now()->addDays(7)->toDateString(),
            'cjelodnevno' => $vrijemeOd === null,
        ];
        if ($vrijemeOd !== null) {
            $payload['cjelodnevno'] = false;
            $payload['vrijeme_od'] = $vrijemeOd;
            $payload['vrijeme_do'] = '22:00';
        }
        $this->occurrenceWriter->create($entry, $payload);
        $this->proposals->propose($entry->fresh(), $this->moderator, true);
        $this->lifecycle->submitForApproval($entry->fresh(), $this->moderator);

        return $entry->fresh();
    }
}
