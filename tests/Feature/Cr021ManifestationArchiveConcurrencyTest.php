<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOccurrence;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr021ManifestationArchiveConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    /** @var array<string, int> */
    private array $baseline = [];

    /** @var list<int> */
    private array $userIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->baseline = [
            'users' => (int) User::query()->max('id'),
            'events' => (int) CulturalEventEntry::query()->max('id'),
            'manifestations' => (int) CulturalManifestation::query()->max('id'),
            'categories' => (int) CulturalCategory::query()->max('id'),
            'activity' => (int) DB::table('cultural_activity_records')->max('id'),
        ];
        config(['app.timezone' => 'Europe/Belgrade']);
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
        DB::table('cultural_activity_records')->where('id', '>', $this->baseline['activity'])->delete();
        CulturalOccurrence::query()->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalManifestation::query()->where('id', '>', $this->baseline['manifestations'])->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        User::query()->where('id', '>', $this->baseline['users'])->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_archive_and_publish_cannot_leave_published_event_on_archived_manifestation(): void
    {
        $expired = $this->publishedEvent('2020-01-01');
        $draft = $this->draftEvent(now()->addDays(12)->toDateString());
        $manifestation = app(ManifestationLifecycle::class)->publishDirectly(
            app(ManifestationWriter::class)->createDraft($this->editor, [
                'naziv' => 'MF konkurencija',
                'event_entry_ids' => [$expired->id, $draft->id],
            ]),
            $this->editor
        );
        DB::commit();

        $result = $this->overlap(
            ['publish', (string) $draft->id, (string) $this->editor->id],
            function () use ($manifestation): void {
                app(ManifestationLifecycle::class)->archiveIfEligible($manifestation->fresh());
            },
            (int) $manifestation->id
        );

        $manifestation = $manifestation->fresh();
        $draft = $draft->fresh();

        $this->assertTrue($manifestation->isArchived(), $result);
        $this->assertFalse($draft->isPublished(), $result);
        $this->assertSame((int) $manifestation->id, (int) $draft->manifestation_id);
        $this->assertStringStartsWith('RESULT:rejected:', $result);
    }

    /**
     * @param  list<string>  $workerArgs
     */
    private function overlap(array $workerArgs, callable $winner, int $lockManifestationId): string
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr021_archive_concurrency.php'), ...$workerArgs],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path()
        );
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 25);

        try {
            $this->assertSame('READY', trim((string) fgets($pipes[1])));
            DB::beginTransaction();
            CulturalManifestation::query()->whereKey($lockManifestationId)->lockForUpdate()->firstOrFail();
            fwrite($pipes[0], "GO\n");
            fflush($pipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($pipes[1])));
            usleep(400000);
            $winner();
            DB::commit();
            $result = trim((string) stream_get_contents($pipes[1]));
            $stderr = trim((string) stream_get_contents($pipes[2]));
            proc_close($process);
            $this->assertSame('', $stderr);

            return $result;
        } catch (\Throwable $e) {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            proc_terminate($process);
            proc_close($process);
            throw $e;
        }
    }

    private function draftEvent(string $date): CulturalEventEntry
    {
        $category = CulturalCategory::create([
            'naziv' => 'Kategorija '.uniqid(),
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Nacrt '.$date,
            'category_id' => $category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => $date,
            'cjelodnevno' => true,
        ]);

        return $entry->fresh(['occurrences']);
    }

    private function publishedEvent(string $date): CulturalEventEntry
    {
        $writeDate = now('Europe/Belgrade')->addDays(30)->toDateString();
        $entry = $this->draftEvent($writeDate);
        $published = app(EventLifecycle::class)->publishDirectly($entry, $this->editor)->fresh(['occurrences']);
        $published->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();

        return $published->fresh(['occurrences']);
    }
}
