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
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr007OccurrenceGeneratorConcurrencyTest extends TestCase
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
            'manifestations' => (int) CulturalManifestation::query()->max('id'),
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
        CulturalOccurrence::query()->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalManifestation::query()->where('id', '>', $this->baseline['manifestations'])->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        User::query()->whereIn('id', $this->userIds)->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_simultaneous_identical_confirm_writes_the_set_once(): void
    {
        $entry = $this->draft();
        $rows = app(OccurrenceGenerator::class)->preview($this->cinema(), $entry);
        DB::commit();

        $result = $this->raceConfirm($entry->id, $rows, function () use ($entry, $rows): void {
            app(OccurrenceGenerator::class)->confirm($entry->fresh(), $rows);
        });

        $this->assertTrue(
            $result === 'RESULT:ok' || str_starts_with($result, 'RESULT:rejected:'),
            $result
        );
        $this->assertSame(3, $entry->fresh()->occurrences()->count());
    }

    public function test_status_change_between_preview_and_confirm_rejects_write(): void
    {
        $entry = $this->draft();
        $rows = app(OccurrenceGenerator::class)->preview($this->cinema(), $entry);
        DB::commit();

        $result = $this->holdThenConfirm(
            ['hold-status', (string) $entry->id, CulturalEventEntry::STATUS_PENDING_APPROVAL],
            $entry->id,
            $rows
        );

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame(0, $entry->fresh()->occurrences()->count());
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $entry->fresh()->status);
    }

    public function test_period_change_between_preview_and_confirm_rejects_write(): void
    {
        $anchor = $this->published('2027-08-01');
        $manifestation = app(ManifestationLifecycle::class)->publishDirectly(
            app(ManifestationWriter::class)->createDraft($this->editor, [
                'naziv' => 'Period CR007',
                'event_entry_ids' => [$anchor->id],
                'period_start' => '2027-08-01',
                'period_end' => '2027-08-31',
            ]),
            $this->editor
        );
        $entry = $this->draft();
        app(ManifestationWriter::class)->linkEvent($manifestation, $entry->id, $this->editor);
        $entry = $entry->fresh();
        $rows = app(OccurrenceGenerator::class)->preview($this->cinema(['count' => 9]), $entry);
        DB::commit();

        $result = $this->holdThenConfirm(
            ['hold-period', (string) $manifestation->id, '2027-08-10', (string) $this->editor->id],
            $entry->id,
            $rows
        );

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame(0, $entry->fresh()->occurrences()->count());
        $this->assertSame('2027-08-10', $manifestation->fresh()->period_end->toDateString());
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function raceConfirm(int $entryId, array $rows, callable $winner): string
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr007_occurrence_concurrency.php'), 'confirm', (string) $entryId, json_encode($rows)],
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

            return $worker;
        } finally {
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
        }
    }

    /**
     * @param  list<string>  $holdArgs
     * @param  list<array<string, mixed>>  $rows
     */
    private function holdThenConfirm(array $holdArgs, int $entryId, array $rows): string
    {
        $holdPipes = [];
        $hold = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr007_occurrence_concurrency.php'), ...$holdArgs],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $holdPipes,
            base_path()
        );
        $this->assertIsResource($hold);
        stream_set_timeout($holdPipes[1], 25);

        $confirmPipes = [];
        $confirm = null;

        try {
            $this->assertSame('READY', trim((string) fgets($holdPipes[1])));
            fwrite($holdPipes[0], "GO\n");
            fflush($holdPipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($holdPipes[1])));
            $this->assertSame('HELD', trim((string) fgets($holdPipes[1])));

            $confirm = proc_open(
                [PHP_BINARY, base_path('tests/Support/cr007_occurrence_concurrency.php'), 'confirm', (string) $entryId, json_encode($rows)],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $confirmPipes,
                base_path()
            );
            $this->assertIsResource($confirm);
            stream_set_timeout($confirmPipes[1], 25);
            $this->assertSame('READY', trim((string) fgets($confirmPipes[1])));
            fwrite($confirmPipes[0], "GO\n");
            fflush($confirmPipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($confirmPipes[1])));
            usleep(400000);
            $this->assertTrue(proc_get_status($confirm)['running'], 'Potvrda nije čekala bravu.');

            fwrite($holdPipes[0], "RELEASE\n");
            fflush($holdPipes[0]);
            $this->assertSame('RESULT:ok', trim((string) fgets($holdPipes[1])));
            proc_close($hold);
            $hold = null;

            $result = trim((string) fgets($confirmPipes[1]));
            $stderr = stream_get_contents($confirmPipes[2]);
            $exit = proc_close($confirm);
            $confirm = null;
            $this->assertSame(0, $exit, $stderr);

            return $result;
        } finally {
            if (is_resource($hold)) {
                proc_terminate($hold);
                proc_close($hold);
            }
            if (is_resource($confirm)) {
                proc_terminate($confirm);
                proc_close($confirm);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function cinema(array $overrides = []): array
    {
        return array_merge([
            'recurrence_type' => 'daily',
            'start_date' => '2027-08-10',
            'count' => 3,
            'slots' => [
                ['vrijeme_od' => '16:00', 'vrijeme_do' => '18:00'],
                ['vrijeme_od' => '18:30', 'vrijeme_do' => '20:30'],
                ['vrijeme_od' => '21:00', 'vrijeme_do' => '23:00'],
            ],
        ], $overrides);
    }

    private function draft(): CulturalEventEntry
    {
        $category = CulturalCategory::create([
            'naziv' => 'Kategorija '.uniqid(),
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);

        return app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'CR007 concurrency',
            'category_id' => $category->id,
        ]);
    }

    private function published(string $date): CulturalEventEntry
    {
        $entry = $this->draft();
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => $date,
            'cjelodnevno' => true,
        ]);

        return app(EventLifecycle::class)->publishDirectly($entry->fresh(), $this->editor);
    }
}
