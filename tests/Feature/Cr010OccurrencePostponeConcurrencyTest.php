<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceLifecycleFingerprint;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr010OccurrencePostponeConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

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
        ];
        $this->seed(RoleSeeder::class);
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->userIds[] = $this->editor->id;
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $eventIds = CulturalEventEntry::query()->where('id', '>', $this->baseline['events'])->pluck('id');
        DB::table('cultural_activity_records')->whereIn('actor_user_id', $this->userIds)->delete();
        DB::table('newsletter_pending_priority_changes')->whereIn('cultural_event_entry_id', $eventIds)->delete();
        CulturalOccurrence::query()->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        User::query()->whereIn('id', $this->userIds)->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_two_overlapping_postpone_requests_accept_only_one(): void
    {
        [, $occurrence] = $this->published();
        $fingerprint = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        DB::commit();

        $this->race(
            ['postpone', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), ''],
            function () use ($occurrence, $fingerprint): void {
                app(OccurrenceLifecycle::class)->postpone($occurrence->fresh(), null, $this->editor, $fingerprint);
            }
        );

        $this->assertSame(CulturalOccurrence::STATUS_POSTPONED, $occurrence->fresh()->status);
        $this->assertSame(1, CulturalOccurrence::query()->whereKey($occurrence->id)->count());
    }

    public function test_two_overlapping_combined_requests_with_new_termin_accept_only_one(): void
    {
        [, $occurrence] = $this->published();
        $fingerprint = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        $termin = ['datum' => now()->addDays(20)->toDateString(), 'cjelodnevno' => true];
        DB::commit();

        $this->race(
            ['postpone-with-termin', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), json_encode($termin), ''],
            function () use ($occurrence, $fingerprint, $termin): void {
                app(OccurrenceLifecycle::class)->postponeWithNewTermin($occurrence->fresh(), $termin, null, $this->editor, $fingerprint);
            }
        );

        $fresh = $occurrence->fresh();
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $fresh->status);
        $this->assertSame($termin['datum'], $fresh->datum->toDateString());
        $this->assertSame(1, CulturalOccurrence::query()->whereKey($occurrence->id)->count());
    }

    public function test_two_overlapping_combined_requests_with_identical_termin_accept_only_one(): void
    {
        [, $occurrence] = $this->published();
        $fingerprint = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        $termin = [
            'datum' => $occurrence->datum->toDateString(),
            'cjelodnevno' => true,
        ];
        DB::commit();

        $this->race(
            ['postpone-with-termin', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), json_encode($termin), ''],
            function () use ($occurrence, $fingerprint, $termin): void {
                app(OccurrenceLifecycle::class)->postponeWithNewTermin($occurrence->fresh(), $termin, null, $this->editor, $fingerprint);
            }
        );

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);
        $this->assertSame($termin['datum'], $occurrence->fresh()->datum->toDateString());
    }

    public function test_two_overlapping_resume_requests_accept_only_one(): void
    {
        [, $occurrence] = $this->published();
        app(OccurrenceLifecycle::class)->postpone($occurrence);
        $occurrence->refresh();
        $fingerprint = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        $termin = ['datum' => now()->addDays(22)->toDateString(), 'cjelodnevno' => true];
        DB::commit();

        $this->race(
            ['resume', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), json_encode($termin)],
            function () use ($occurrence, $fingerprint, $termin): void {
                app(OccurrenceLifecycle::class)->resumeWithNewTermin($occurrence->fresh(), $termin, $this->editor, $fingerprint);
            }
        );

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);
        $this->assertSame($termin['datum'], $occurrence->fresh()->datum->toDateString());
    }

    public function test_held_action_lock_rejects_second_request_in_same_second(): void
    {
        [, $occurrence] = $this->published();
        $fingerprint = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        DB::commit();

        $result = $this->holdThenAct(
            (int) $occurrence->id,
            ['postpone', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), '']
        );

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame(CulturalOccurrence::STATUS_POSTPONED, $occurrence->fresh()->status);
        $this->assertSame(1, (int) $occurrence->fresh()->lifecycle_version);
    }

    public function test_same_second_sequential_identical_combined_action_is_rejected_or_stops(): void
    {
        [, $occurrence] = $this->published();
        $fingerprint = OccurrenceLifecycleFingerprint::fromOccurrence($occurrence);
        $termin = [
            'datum' => $occurrence->datum->toDateString(),
            'cjelodnevno' => true,
        ];
        DB::commit();

        $first = $this->runWorker(['postpone-with-termin', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), json_encode($termin), '']);
        $second = $this->runWorker(['postpone-with-termin', (string) $occurrence->id, (string) $this->editor->id, json_encode($fingerprint), json_encode($termin), '']);

        $this->assertSame('RESULT:ok', $first);
        $this->assertTrue(
            str_starts_with($second, 'RESULT:rejected:'),
            'Ista sekunda i dva taba: drugi identični objedinjeni zahtjev je prošao. '.$second
        );
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);
        $this->assertSame(1, (int) $occurrence->fresh()->lifecycle_version);
    }

    /**
     * @param  list<string>  $workerArgs
     */
    private function race(array $workerArgs, callable $winner): void
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr010_occurrence_concurrency.php'), ...$workerArgs],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path()
        );
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 25);

        try {
            $this->assertSame('READY', trim((string) fgets($pipes[1])));
            fwrite($pipes[0], "GO\n");
            fflush($pipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($pipes[1])));
            try {
                $winner();
                $main = 'RESULT:ok';
            } catch (\App\Exceptions\CulturalEventDomainException $e) {
                $main = 'RESULT:rejected:'.$e->getMessage();
            }
            $worker = trim((string) fgets($pipes[1]));
            $stderr = stream_get_contents($pipes[2]);
            $exit = proc_close($process);
            $process = null;
            $this->assertSame(0, $exit, $stderr);
            $this->assertTrue(
                ($main === 'RESULT:ok' && str_starts_with($worker, 'RESULT:rejected:'))
                || ($worker === 'RESULT:ok' && str_starts_with($main, 'RESULT:rejected:')),
                $main.' | '.$worker
            );
        } finally {
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
        }
    }

    /**
     * @param  list<string>  $actionArgs
     */
    private function holdThenAct(int $occurrenceId, array $actionArgs): string
    {
        $holdPipes = [];
        $hold = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr010_occurrence_concurrency.php'), 'hold-row', (string) $occurrenceId],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $holdPipes,
            base_path()
        );
        $this->assertIsResource($hold);
        stream_set_timeout($holdPipes[1], 25);

        $action = null;
        $actionPipes = [];

        try {
            $this->assertSame('READY', trim((string) fgets($holdPipes[1])));
            fwrite($holdPipes[0], "GO\n");
            fflush($holdPipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($holdPipes[1])));
            $this->assertSame('HELD', trim((string) fgets($holdPipes[1])));

            $action = proc_open(
                [PHP_BINARY, base_path('tests/Support/cr010_occurrence_concurrency.php'), ...$actionArgs],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $actionPipes,
                base_path()
            );
            $this->assertIsResource($action);
            stream_set_timeout($actionPipes[1], 25);
            $this->assertSame('READY', trim((string) fgets($actionPipes[1])));
            fwrite($actionPipes[0], "GO\n");
            fflush($actionPipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($actionPipes[1])));
            fwrite($holdPipes[0], "RELEASE\n");
            fflush($holdPipes[0]);
            $this->assertSame('RESULT:ok', trim((string) fgets($holdPipes[1])));
            $result = trim((string) fgets($actionPipes[1]));
            proc_close($action);
            proc_close($hold);
            $action = null;
            $hold = null;

            return $result;
        } finally {
            if (is_resource($action)) {
                proc_terminate($action);
                proc_close($action);
            }
            if (is_resource($hold)) {
                proc_terminate($hold);
                proc_close($hold);
            }
        }
    }

    /**
     * @param  list<string>  $args
     */
    private function runWorker(array $args): string
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr010_occurrence_concurrency.php'), ...$args],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path()
        );
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 25);
        $this->assertSame('READY', trim((string) fgets($pipes[1])));
        fwrite($pipes[0], "GO\n");
        fflush($pipes[0]);
        $this->assertSame('ATTEMPT', trim((string) fgets($pipes[1])));
        $result = trim((string) fgets($pipes[1]));
        $stderr = stream_get_contents($pipes[2]);
        $exit = proc_close($process);
        $this->assertSame(0, $exit, $stderr.' '.$result);

        return $result;
    }

    /**
     * @return array{0: CulturalEventEntry, 1: CulturalOccurrence}
     */
    private function published(): array
    {
        $category = CulturalCategory::create([
            'naziv' => 'CR010 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'CR010 race',
            'category_id' => $category->id,
        ]);
        $occurrence = app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(9)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->publishDirectly($entry->fresh(), $this->editor);

        return [$entry->fresh(), $occurrence->fresh()];
    }
}
