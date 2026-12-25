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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr008FeaturedProposalConcurrencyTest extends TestCase
{
    use RefreshDatabase;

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
            'naziv' => 'CR008 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR008 race org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR008 race org',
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
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $eventIds = CulturalEventEntry::query()->where('id', '>', $this->baseline['events'])->pluck('id');
        DB::table('cultural_activity_records')->whereIn('target_id', $eventIds)->delete();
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
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_two_concurrent_featured_publications_cannot_exceed_three_slots(): void
    {
        $writer = app(EventWriter::class);
        $lifecycle = app(EventLifecycle::class);
        for ($i = 0; $i < 2; $i++) {
            $occupied = $this->makeReadyDraft('Zauzet '.$i);
            $lifecycle->publishDirectly($occupied, $this->editor);
            $writer->updateContent($occupied->fresh(), $this->editor, ['featured' => true]);
        }

        $first = $this->makeReadyDraft('Race A', true);
        $second = $this->makeReadyDraft('Race B', true);
        DB::commit();

        $workerA = $this->startWorker('publish', $first->id, $this->editor->id);
        $workerB = $this->startWorker('publish', $second->id, $this->editor->id);
        $this->go($workerA);
        $this->go($workerB);
        $resultA = $this->finish($workerA);
        $resultB = $this->finish($workerB);

        $ok = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:ok:'))->count();
        $rejected = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:rejected:'))->count();
        $this->assertSame(1, $ok, $resultA.' | '.$resultB);
        $this->assertSame(1, $rejected, $resultA.' | '.$resultB);
        $this->assertSame(3, CulturalEventEntry::currentFeaturedAktuelniCount());
        $this->assertSame(1, CulturalEventEntry::query()->whereIn('naslov', ['Race A', 'Race B'])->where('status', 'published')->where('featured', true)->count());
    }

    public function test_concurrent_accept_and_reject_on_the_same_proposal_apply_one_decision(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => 'Ista odluka',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        app(FeaturedProposalService::class)->propose($entry, $this->moderator, true);
        DB::commit();

        $accept = $this->startWorker('accept', $entry->id, $this->editor->id);
        $reject = $this->startWorker('reject', $entry->id, $this->editor->id);
        $this->go($accept);
        $this->go($reject);
        $resultA = $this->finish($accept);
        $resultB = $this->finish($reject);

        $ok = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:ok:'))->count();
        $rejected = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:rejected:'))->count();
        $this->assertSame(1, $ok, $resultA.' | '.$resultB);
        $this->assertSame(1, $rejected, $resultA.' | '.$resultB);

        $entry->refresh();
        $this->assertContains($entry->featured_proposal_status, [
            CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED,
            CulturalEventEntry::FEATURED_PROPOSAL_REJECTED,
        ], true);
        if ($entry->featured_proposal_status === CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED) {
            $this->assertTrue((bool) $entry->featured);
        } else {
            $this->assertFalse((bool) $entry->featured);
        }
    }

    private function makeReadyDraft(string $naslov, bool $featured = false): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'featured' => $featured,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(5)->toDateString(),
            'cjelodnevno' => true,
        ]);

        return $entry->fresh();
    }

    /**
     * @return array{0: resource, 1: array<int, resource>}
     */
    private function startWorker(string $action, int $entryId, int $actorId, string $extra = ''): array
    {
        $pipes = [];
        $process = proc_open(
            [
                PHP_BINARY,
                base_path('tests/Support/cr008_featured_concurrency.php'),
                $action,
                (string) $entryId,
                (string) $actorId,
                $extra,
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
