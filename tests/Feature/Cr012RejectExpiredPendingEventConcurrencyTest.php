<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr012RejectExpiredPendingEventConcurrencyTest extends TestCase
{
    private User $editor;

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
        $this->userIds = [$this->editor->id];
        $this->category = CulturalCategory::create([
            'naziv' => 'CR012 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR012 race org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR012 race org',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);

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
        DB::table('cultural_occurrences')->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        $organizers = CulturalOrganizer::query()->where('id', '>', $this->baseline['organizers'])->get(['id', 'approved_creation_request_id']);
        $organizerIds = $organizers->pluck('id');
        $requestIds = $organizers->pluck('approved_creation_request_id');
        DB::table('cultural_moderator_authorizations')->whereIn('organizer_id', $organizerIds)->delete();
        CulturalOrganizer::query()->whereIn('id', $organizerIds)->delete();
        DB::table('cultural_organizer_creation_requests')->whereIn('id', $requestIds)->delete();
        User::query()->where('id', '>', $this->baseline['users'])->delete();
        parent::tearDown();
    }

    public function test_concurrent_approve_and_reject_apply_one_decision(): void
    {
        $entry = $this->makeExpiredPending('Race approve reject');
        DB::commit();

        $approve = $this->startWorker('approve', $entry->id, $this->editor->id);
        $reject = $this->startWorker('reject', $entry->id, $this->editor->id);
        $this->go($approve);
        $this->go($reject);
        $resultA = $this->finish($approve);
        $resultB = $this->finish($reject);

        $ok = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:ok:'))->count();
        $blocked = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:rejected:'))->count();
        $this->assertSame(1, $ok, $resultA.' | '.$resultB);
        $this->assertSame(1, $blocked, $resultA.' | '.$resultB);
        $this->assertSame(CulturalEventEntry::STATUS_REJECTED, $entry->fresh()->status);
    }

    public function test_concurrent_return_and_reject_apply_one_decision(): void
    {
        $entry = $this->makeExpiredPending('Race return reject');
        DB::commit();

        $return = $this->startWorker('return', $entry->id, $this->editor->id, 'Vrati');
        $reject = $this->startWorker('reject', $entry->id, $this->editor->id);
        $this->go($return);
        $this->go($reject);
        $resultA = $this->finish($return);
        $resultB = $this->finish($reject);

        $ok = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:ok:'))->count();
        $blocked = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:rejected:'))->count();
        $this->assertSame(1, $ok, $resultA.' | '.$resultB);
        $this->assertSame(1, $blocked, $resultA.' | '.$resultB);
        $this->assertSame(CulturalEventEntry::STATUS_REJECTED, $entry->fresh()->status);
    }

    public function test_repeated_reject_does_not_change_first_decision(): void
    {
        $entry = $this->makeExpiredPending('Ponovljeno');
        app(EventLifecycle::class)->reject($entry, $this->editor, 'Prvi razlog');
        DB::commit();

        $first = $this->startWorker('reject', $entry->id, $this->editor->id, 'Drugi razlog');
        $second = $this->startWorker('reject', $entry->id, $this->editor->id, 'Treci razlog');
        $this->go($first);
        $this->go($second);
        $resultA = $this->finish($first);
        $resultB = $this->finish($second);

        $this->assertStringStartsWith('RESULT:rejected:', $resultA);
        $this->assertStringStartsWith('RESULT:rejected:', $resultB);
        $this->assertSame('Prvi razlog', $entry->fresh()->rejection_reason);
        $this->assertSame(CulturalEventEntry::STATUS_REJECTED, $entry->fresh()->status);
    }

    private function makeExpiredPending(string $naslov): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(5)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), \Tests\Support\CulturalEventSubmitActor::forEntry($entry->fresh()));
        $entry->occurrences()->firstOrFail()->update([
            'datum' => now()->subDays(2)->toDateString(),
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
                base_path('tests/Support/cr012_reject_concurrency.php'),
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
