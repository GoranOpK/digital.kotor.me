<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedLimitGuard;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Tests\TestCase;

class Cr020FeaturedWaitingQueueConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private CulturalCategory $category;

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
        $this->userIds = [$this->editor->id];
        $this->category = CulturalCategory::create([
            'naziv' => 'CR020 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $eventIds = CulturalEventEntry::query()->where('id', '>', $this->baseline['events'])->pluck('id');
        DB::table('cultural_featured_queue_entries')->whereIn('event_entry_id', $eventIds)->delete();
        DB::table('cultural_activity_records')->whereIn('target_id', $eventIds)->delete();
        DB::table('cultural_occurrences')->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        User::query()->whereIn('id', $this->userIds)->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_concurrent_publishes_cannot_exceed_three_featured_slots(): void
    {
        $writer = app(EventWriter::class);
        $lifecycle = app(EventLifecycle::class);
        for ($i = 0; $i < 2; $i++) {
            $occupied = $this->makeReadyDraft('Zauzet '.$i, true);
            $lifecycle->publishDirectly($occupied, $this->editor);
        }

        $first = $this->makeReadyDraft('Race A', true);
        $second = $this->makeReadyDraft('Race B', true);
        DB::commit();

        $workerA = $this->startWorker('publish', $first->id);
        $workerB = $this->startWorker('publish', $second->id);
        $this->go($workerA);
        $this->go($workerB);
        $resultA = $this->finish($workerA);
        $resultB = $this->finish($workerB);

        $ok = collect([$resultA, $resultB])->filter(fn ($row) => str_starts_with($row, 'RESULT:ok:'))->count();
        $this->assertSame(2, $ok, $resultA.' | '.$resultB);
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertSame(1, CulturalEventEntry::query()->whereIn('naslov', ['Race A', 'Race B'])->where('featured', true)->count());
        $this->assertSame(1, CulturalEventEntry::query()->whereIn('naslov', ['Race A', 'Race B'])->whereHas('featuredQueueEntry')->count());
        $this->assertSame(0, CulturalEventEntry::query()->where('featured', true)->whereHas('featuredQueueEntry')->count());
    }

    public function test_concurrent_unfeature_and_lifecycle_fill_once(): void
    {
        $lifecycle = app(EventLifecycle::class);
        $writer = app(EventWriter::class);
        $featured = [];
        for ($i = 0; $i < 3; $i++) {
            $entry = $this->makeReadyDraft('Slot '.$i, true);
            $lifecycle->publishDirectly($entry, $this->editor);
            $featured[] = $entry->fresh();
        }
        $queued = $this->makeReadyDraft('Ceka', true);
        $lifecycle->publishDirectly($queued, $this->editor);
        DB::commit();

        $unfeature = $this->startWorker('unfeature', $featured[0]->id);
        $lifecycleWorker = $this->startWorker('lifecycle', $featured[0]->id);
        $this->go($unfeature);
        $this->go($lifecycleWorker);
        $resultA = $this->finish($unfeature);
        $resultB = $this->finish($lifecycleWorker);

        $this->assertTrue(str_starts_with($resultA, 'RESULT:ok:'), $resultA.' | '.$resultB);
        $this->assertTrue(str_starts_with($resultB, 'RESULT:ok:'), $resultA.' | '.$resultB);
        $this->assertSame(3, CulturalEventEntry::currentPubliclyFeaturedCount());
        $this->assertTrue((bool) $queued->fresh()->featured);
        $this->assertFalse($queued->fresh()->isQueuedForFeaturing());
        $this->assertLessThanOrEqual(3, CulturalEventEntry::query()->where('featured', true)->where('status', 'published')->count());
    }

    public function test_other_connection_cannot_take_lock_before_outer_transaction_ends(): void
    {
        $guard = app(FeaturedLimitGuard::class);
        $other = $this->openOtherConnection();

        try {
            $this->assertGreaterThan(0, DB::transactionLevel());
            $guard->synchronized(function () use ($other): void {
                $this->assertFalse($this->otherConnectionCanAcquireLock($other));
            });
            $this->assertFalse(
                $this->otherConnectionCanAcquireLock($other),
                'Ključ je oslobođen prije završetka spoljne transakcije.'
            );

            DB::transaction(function () use ($guard, $other): void {
                $guard->synchronized(function () use ($other): void {
                    $this->assertFalse($this->otherConnectionCanAcquireLock($other));
                });
            });
            $this->assertFalse($this->otherConnectionCanAcquireLock($other));
        } finally {
            $this->otherConnectionReleaseLock($other);
        }
    }

    public function test_other_connection_can_take_lock_after_rollback_without_closing_first_connection(): void
    {
        $guard = app(FeaturedLimitGuard::class);
        $other = $this->openOtherConnection();
        $firstConnectionId = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;

        try {
            $guard->synchronized(function () use ($other): void {
                $this->assertFalse($this->otherConnectionCanAcquireLock($other));
            });
            $this->assertFalse($this->otherConnectionCanAcquireLock($other));

            DB::rollBack();

            $this->assertSame($firstConnectionId, (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
            $this->assertTrue($this->otherConnectionCanAcquireLock($other));
            $this->otherConnectionReleaseLock($other);

            DB::beginTransaction();
            $guard->synchronized(function () use ($other): void {
                $this->assertFalse($this->otherConnectionCanAcquireLock($other));
            });
            $this->assertFalse($this->otherConnectionCanAcquireLock($other));
        } finally {
            $this->otherConnectionReleaseLock($other);
            if (DB::transactionLevel() === 0) {
                DB::beginTransaction();
            }
        }
    }

    public function test_other_connection_can_take_lock_after_commit_without_closing_first_connection(): void
    {
        $guard = app(FeaturedLimitGuard::class);
        $other = $this->openOtherConnection();
        $firstConnectionId = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;

        try {
            DB::commit();
            DB::beginTransaction();

            $guard->synchronized(function () use ($other): void {
                $this->assertFalse($this->otherConnectionCanAcquireLock($other));
            });
            $this->assertFalse($this->otherConnectionCanAcquireLock($other));

            DB::commit();

            $this->assertSame($firstConnectionId, (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
            $this->assertTrue($this->otherConnectionCanAcquireLock($other));
        } finally {
            $this->otherConnectionReleaseLock($other);
            if (DB::transactionLevel() === 0) {
                DB::beginTransaction();
            }
        }
    }

    public function test_lock_is_released_after_exception_once_outer_transaction_rolls_back(): void
    {
        $guard = app(FeaturedLimitGuard::class);
        $other = $this->openOtherConnection();
        $firstConnectionId = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;

        try {
            try {
                $guard->synchronized(function (): void {
                    throw new RuntimeException('CR-020 lock rollback');
                });
                $this->fail('Izuzetak iz zaključane operacije nije proslijeđen.');
            } catch (RuntimeException $e) {
                $this->assertSame('CR-020 lock rollback', $e->getMessage());
            }

            $this->assertGreaterThan(0, DB::transactionLevel());
            $this->assertFalse($this->otherConnectionCanAcquireLock($other));

            DB::rollBack();

            $this->assertSame($firstConnectionId, (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
            $this->assertTrue($this->otherConnectionCanAcquireLock($other));
        } finally {
            $this->otherConnectionReleaseLock($other);
            if (DB::transactionLevel() === 0) {
                DB::beginTransaction();
            }
        }
    }

    private function makeReadyDraft(string $naslov, bool $featured): CulturalEventEntry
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
    private function startWorker(string $action, int $entryId): array
    {
        $pipes = [];
        $process = proc_open(
            [
                PHP_BINARY,
                base_path('tests/Support/cr020_featured_queue_concurrency.php'),
                $action,
                (string) $entryId,
                (string) $this->editor->id,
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

    private function openOtherConnection(): PDO
    {
        $config = config('database.connections.mysql');
        $this->assertSame('opstinakotor_digital_testing', $config['database']);

        return new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s',
                $config['host'],
                $config['port'],
                $config['database']
            ),
            (string) $config['username'],
            (string) $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    private function otherConnectionCanAcquireLock(PDO $other): bool
    {
        $acquired = $other->query("SELECT GET_LOCK('kk:cultural-featured-limit', 0)")->fetchColumn();

        return (int) $acquired === 1;
    }

    private function otherConnectionReleaseLock(PDO $other): void
    {
        $other->query("SELECT RELEASE_LOCK('kk:cultural-featured-limit')");
    }
}
