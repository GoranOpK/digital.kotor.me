<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr013OccurrenceExpiryConcurrencyTest extends TestCase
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
            'naziv' => 'CR013 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => 'CR013 race org',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $this->organizer = CulturalOrganizer::create([
            'naziv' => 'CR013 race org',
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
        CulturalModeratorAuthorization::query()->whereIn('organizer_id', $organizers->pluck('id'))->delete();
        CulturalOrganizer::query()->whereIn('id', $organizers->pluck('id'))->delete();
        DB::table('cultural_organizer_creation_requests')->whereIn('id', $organizers->pluck('approved_creation_request_id'))->delete();
        User::query()->whereIn('id', $this->userIds)->delete();
        parent::tearDown();
    }

    public function test_concurrent_expired_generator_confirm_writes_nothing(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Race generator',
            'category_id' => $this->category->id,
        ]);
        $rows = [[
            'datum' => now()->subDay()->toDateString(),
            'cjelodnevno' => true,
            'vrijeme_od' => null,
            'vrijeme_do' => null,
            'location_id' => null,
            'location_manual_name' => null,
        ]];
        DB::commit();

        $first = $this->startWorker('confirm', $entry->id, $this->editor->id, json_encode($rows));
        $second = $this->startWorker('confirm', $entry->id, $this->editor->id, json_encode($rows));
        $this->go($first);
        $this->go($second);
        $resultA = $this->finish($first);
        $resultB = $this->finish($second);

        $this->assertStringStartsWith('RESULT:rejected:', $resultA, $resultA);
        $this->assertStringStartsWith('RESULT:rejected:', $resultB, $resultB);
        $this->assertSame(0, CulturalOccurrence::query()->where('event_entry_id', $entry->id)->count());
    }

    public function test_concurrent_submit_and_publish_reject_expired_locked_state(): void
    {
        $submitEntry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Race submit',
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        app(OccurrenceWriter::class)->create($submitEntry, [
            'datum' => now()->addDays(4)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $submitEntry->occurrences()->firstOrFail()->update([
            'datum' => now()->subDays(2)->toDateString(),
        ]);

        $publishEntry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Race publish',
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($publishEntry, [
            'datum' => now()->addDays(4)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $publishEntry->occurrences()->firstOrFail()->update([
            'datum' => now()->subDays(2)->toDateString(),
        ]);
        DB::commit();

        $submitA = $this->startWorker('submit', $submitEntry->id, $this->moderator->id);
        $submitB = $this->startWorker('submit', $submitEntry->id, $this->moderator->id);
        $this->go($submitA);
        $this->go($submitB);
        $submitResultA = $this->finish($submitA);
        $submitResultB = $this->finish($submitB);
        $this->assertStringStartsWith('RESULT:rejected:', $submitResultA, $submitResultA);
        $this->assertStringStartsWith('RESULT:rejected:', $submitResultB, $submitResultB);
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $submitEntry->fresh()->status);

        $publishA = $this->startWorker('publish', $publishEntry->id, $this->editor->id);
        $publishB = $this->startWorker('publish', $publishEntry->id, $this->editor->id);
        $this->go($publishA);
        $this->go($publishB);
        $publishResultA = $this->finish($publishA);
        $publishResultB = $this->finish($publishB);
        $this->assertStringStartsWith('RESULT:rejected:', $publishResultA, $publishResultA);
        $this->assertStringStartsWith('RESULT:rejected:', $publishResultB, $publishResultB);
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $publishEntry->fresh()->status);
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
                base_path('tests/Support/cr013_occurrence_expiry_concurrency.php'),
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
        $this->assertSame(0, $exit, $stderr);

        return $result;
    }
}
