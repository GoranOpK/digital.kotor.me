<?php

namespace Tests\Feature;

use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\CulturalEventDomain\DraftEventEditFormGuard;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr018DraftEditWorkflowConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private CulturalOrganizer $organizer;

    /** @var list<int> */
    private array $userIds = [];

    /** @var array<string, int> */
    private array $baseline = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());
        $this->baseline = [
            'users' => (int) User::query()->max('id'),
            'events' => (int) CulturalEventEntry::query()->max('id'),
            'categories' => (int) CulturalCategory::query()->max('id'),
            'organizers' => (int) CulturalOrganizer::query()->max('id'),
            'activity' => (int) CulturalActivityRecord::query()->max('id'),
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
        $this->userIds[] = $this->editor->id;
        $this->userIds[] = $this->moderator->id;
        $this->organizer = $this->makeOrganizer('CR018 race org');
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $this->moderator->id,
            'organizer_id' => $this->organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $eventIds = CulturalEventEntry::query()->where('id', '>', $this->baseline['events'])->pluck('id');
        DB::table('cultural_activity_records')->where('id', '>', $this->baseline['activity'])->delete();
        DB::table('newsletter_pending_priority_changes')->whereIn('cultural_event_entry_id', $eventIds)->delete();
        CulturalOccurrence::query()->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        CulturalModeratorAuthorization::query()->where('organizer_id', $this->organizer->id)->delete();
        CulturalOrganizer::query()->where('id', '>', $this->baseline['organizers'])->delete();
        CulturalOrganizerCreationRequest::query()->where('submitter_user_id', $this->editor->id)->delete();
        User::query()->whereIn('id', $this->userIds)->delete();
        DB::table('cache')->where('key', 'like', '%kk:draft-edit-form:%')->delete();
        DB::table('cache_locks')->where('key', 'like', '%kk:draft-edit-form:%')->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_two_overlapping_submit_requests_of_the_same_draft_form_submit_once(): void
    {
        $category = CulturalCategory::create([
            'naziv' => 'CR018 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $entry = app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => 'CR018 race',
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(6)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $token = app(DraftEventEditFormGuard::class)->issue($this->moderator, 'moderator', (int) $entry->id);
        DB::commit();

        $payload = json_encode([
            'naslov' => 'CR018 race submitted',
            'opis' => null,
            'organizer_id' => $this->organizer->id,
            'organizer_manual_name' => null,
            'category_id' => $category->id,
            'tag_ids' => [],
        ], JSON_THROW_ON_ERROR);

        [$first, $second] = $this->race($token, (int) $entry->id, $payload);

        $this->assertTrue(
            str_starts_with($first, 'RESULT:ok:') && str_starts_with($second, 'RESULT:ok:'),
            $first.' | '.$second
        );

        $fresh = $entry->fresh();
        $this->assertTrue($fresh->isPendingApproval());
        $this->assertSame('CR018 race submitted', $fresh->naslov);
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_02, $entry->id))->count());
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function race(string $token, int $entryId, string $payload): array
    {
        $first = $this->startWorker($token, $entryId, $payload);
        $second = $this->startWorker($token, $entryId, $payload);
        $this->go($first);
        $this->go($second);

        return [$this->finish($first), $this->finish($second)];
    }

    /**
     * @return array{0: resource, 1: array<int, resource>}
     */
    private function startWorker(string $token, int $entryId, string $payload): array
    {
        $pipes = [];
        $process = proc_open(
            [
                PHP_BINARY,
                base_path('tests/Support/cr018_draft_edit_concurrency.php'),
                $token,
                (string) $this->moderator->id,
                (string) $entryId,
                $payload,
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
