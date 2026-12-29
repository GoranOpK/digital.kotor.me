<?php

namespace Tests\Feature;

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
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr008CancelledEventFeaturedGuardConcurrencyTest extends TestCase
{
    private User $editor;

    private User $moderator;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    /** @var list<int> */
    private array $userIds = [];

    /** @var array<string, int> */
    private array $baseline = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->baseline = [
            'users' => (int) User::query()->max('id'),
            'events' => (int) CulturalEventEntry::query()->max('id'),
            'categories' => (int) CulturalCategory::query()->max('id'),
            'organizers' => (int) CulturalOrganizer::query()->max('id'),
        ];
        $this->seed(RoleSeeder::class);
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->userIds = [$this->editor->id, $this->moderator->id];
        $this->category = CulturalCategory::create([
            'naziv' => 'CR008 otkazan race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR008 otkazan race org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR008 otkazan race org',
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
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', config('database.connections.mysql.host'));
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $eventIds = CulturalEventEntry::query()->where('id', '>', $this->baseline['events'])->pluck('id');
        DB::table('cultural_activity_records')->whereIn('target_id', $eventIds)->delete();
        DB::table('newsletter_pending_priority_changes')->whereIn('cultural_event_entry_id', $eventIds)->delete();
        DB::table('cultural_occurrences')->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        $organizers = CulturalOrganizer::query()->where('id', '>', $this->baseline['organizers'])->get(['id', 'approved_creation_request_id']);
        $organizerIds = $organizers->pluck('id');
        $requestIds = $organizers->pluck('approved_creation_request_id');
        DB::table('cultural_moderator_authorizations')->whereIn('organizer_id', $organizerIds)->delete();
        CulturalOrganizer::query()->whereIn('id', $organizerIds)->delete();
        DB::table('cultural_organizer_creation_requests')->whereIn('id', $requestIds)->delete();
        User::query()->whereIn('id', $this->userIds)->delete();
        parent::tearDown();
    }

    public function test_concurrent_cancel_and_accept_leave_cancelled_event_without_accepted_proposal(): void
    {
        $entry = $this->publishedPendingProposal('Race cancel accept');
        DB::commit();

        $cancel = $this->startWorker('cancel', $entry->id, $this->editor->id);
        $accept = $this->startWorker('accept', $entry->id, $this->editor->id);
        $this->go($cancel);
        $this->go($accept);
        $resultCancel = $this->finish($cancel);
        $resultAccept = $this->finish($accept);

        $entry->refresh();
        $this->assertTrue($entry->isCancelled(), $resultCancel.' | '.$resultAccept);
        $this->assertFalse((bool) $entry->featured);
        $this->assertStringStartsWith('RESULT:ok:cancelled', $resultCancel, $resultCancel.' | '.$resultAccept);

        if (str_starts_with($resultAccept, 'RESULT:ok:')) {
            $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED, $entry->featured_proposal_status);
        } else {
            $this->assertStringStartsWith('RESULT:rejected:', $resultAccept, $resultCancel.' | '.$resultAccept);
            $this->assertStringContainsString('otkazan', $resultAccept);
            $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
            $this->assertNull($entry->featured_decision_by);
        }
    }

    public function test_concurrent_cancel_and_reject_leave_cancelled_event_without_reject_write_after_cancel(): void
    {
        $entry = $this->publishedPendingProposal('Race cancel reject');
        DB::commit();

        $cancel = $this->startWorker('cancel', $entry->id, $this->editor->id);
        $reject = $this->startWorker('reject', $entry->id, $this->editor->id);
        $this->go($cancel);
        $this->go($reject);
        $resultCancel = $this->finish($cancel);
        $resultReject = $this->finish($reject);

        $entry->refresh();
        $this->assertTrue($entry->isCancelled(), $resultCancel.' | '.$resultReject);
        $this->assertFalse((bool) $entry->featured);
        $this->assertStringStartsWith('RESULT:ok:cancelled', $resultCancel, $resultCancel.' | '.$resultReject);

        if (str_starts_with($resultReject, 'RESULT:ok:')) {
            $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_REJECTED, $entry->featured_proposal_status);
        } else {
            $this->assertStringStartsWith('RESULT:rejected:', $resultReject, $resultCancel.' | '.$resultReject);
            $this->assertStringContainsString('otkazan', $resultReject);
            $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->featured_proposal_status);
            $this->assertNull($entry->featured_decision_by);
        }
    }

    public function test_concurrent_cancel_and_direct_featuring_leave_cancelled_event_unfeatured(): void
    {
        $entry = $this->publishedEvent('Race cancel feature');
        DB::commit();

        $cancel = $this->startWorker('cancel', $entry->id, $this->editor->id);
        $feature = $this->startWorker('feature', $entry->id, $this->editor->id);
        $this->go($cancel);
        $this->go($feature);
        $resultCancel = $this->finish($cancel);
        $resultFeature = $this->finish($feature);

        $entry->refresh();
        $this->assertTrue($entry->isCancelled(), $resultCancel.' | '.$resultFeature);
        $this->assertFalse((bool) $entry->featured);
        $this->assertStringStartsWith('RESULT:ok:cancelled', $resultCancel, $resultCancel.' | '.$resultFeature);

        if (! str_starts_with($resultFeature, 'RESULT:ok:')) {
            $this->assertStringStartsWith('RESULT:rejected:', $resultFeature, $resultCancel.' | '.$resultFeature);
        }
    }

    private function publishedPendingProposal(string $naslov): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $naslov,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(6)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(FeaturedProposalService::class)->propose($entry->fresh(), $this->moderator, true);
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
        $entry = app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $naslov,
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(6)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), $this->moderator);
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor);

        return $entry->fresh();
    }

    /**
     * @return array{0: resource, 1: array<int, resource>}
     */
    private function startWorker(string $action, int $entryId, int $actorId): array
    {
        $pipes = [];
        $process = proc_open(
            [
                PHP_BINARY,
                base_path('tests/Support/cr008_featured_concurrency.php'),
                $action,
                (string) $entryId,
                (string) $actorId,
            ],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path()
        );
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 25);
        $this->assertSame('READY', trim((string) fgets($pipes[1])));

        return [$process, $pipes];
    }

    /**
     * @param  array{0: resource, 1: array<int, resource>}  $worker
     */
    private function go(array $worker): void
    {
        fwrite($worker[1][0], "GO\n");
        fflush($worker[1][0]);
        $this->assertSame('ATTEMPT', trim((string) fgets($worker[1][1])));
    }

    /**
     * @param  array{0: resource, 1: array<int, resource>}  $worker
     */
    private function finish(array $worker): string
    {
        $result = trim((string) fgets($worker[1][1]));
        $stderr = stream_get_contents($worker[1][2]);
        $exit = proc_close($worker[0]);
        $this->assertSame(0, $exit, $stderr.' '.$result);

        return $result;
    }
}
