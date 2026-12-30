<?php

namespace Tests\Feature;

use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalOrganizer;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ModeratorManifestationPeriodGuard;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesManifestationLinkFixtures;
use Tests\TestCase;

/**
 * KK-SEC-002 — stvarne konkurentne InnoDB transakcije na izolovanoj test bazi.
 */
class KkSec002ManifestationLinkConcurrencyTest extends TestCase
{
    use CreatesManifestationLinkFixtures;
    use RefreshDatabase;

    private const TABLES = [
        'cultural_activity_records',
        'cultural_occurrences',
        'cultural_event_entries',
        'cultural_manifestations',
        'cultural_moderator_authorizations',
        'cultural_organizers',
        'cultural_organizer_creation_requests',
        'cultural_categories',
        'users',
    ];

    /** @var array<string, int> */
    private array $baseline = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::TABLES as $table) {
            $this->baseline[$table] = (int) DB::table($table)->max('id');
        }
        $this->seed(RoleSeeder::class);
        $this->setUpLinkFixtures();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($this->baseline as $table => $max) {
            DB::table($table)->where('id', '>', $max)->delete();
        }
        DB::beginTransaction();
        parent::tearDown();
    }

    public static function actions(): array
    {
        return ['link' => ['link'], 'unlink' => ['unlink'], 'move' => ['move']];
    }

    #[DataProvider('actions')]
    public function test_target_reassigned_while_waiting_is_forbidden(string $action): void
    {
        [$target, , $event] = $this->scenario($action);

        $this->assertRaceDenied($action, $target, $event, $target, fn () => $this->writer
            ->updateContent($target->fresh(), $this->editor, ['organizer_id' => $this->orgB->id]));
    }

    public function test_source_reassigned_while_waiting_is_forbidden(): void
    {
        [$target, $source, $event] = $this->scenario('move');

        $this->assertRaceDenied('move', $target, $event, $source, fn () => $this->writer
            ->updateContent($source->fresh(), $this->editor, ['organizer_id' => $this->orgB->id]));
    }

    #[DataProvider('actions')]
    public function test_event_reassigned_while_waiting_is_forbidden(string $action): void
    {
        [$target, , $event] = $this->scenario($action);

        $this->assertRaceDenied($action, $target, $event, $event, fn () => $event->fresh()
            ->forceFill(['organizer_id' => $this->orgB->id])->save());
    }

    #[DataProvider('actions')]
    public function test_grant_revoked_while_waiting_is_forbidden(string $action): void
    {
        [$target, , $event] = $this->scenario($action);

        $this->assertRaceDenied($action, $target, $event, $this->orgA, fn () => $this->revoke($this->modA, $this->orgA));
    }

    public function test_organizer_deactivated_while_waiting_is_forbidden(): void
    {
        [$target, , $event] = $this->scenario('link');

        $this->assertRaceDenied('link', $target, $event, $this->orgA, fn () => $this->orgA->fresh()
            ->forceFill(['status' => CulturalOrganizer::STATUS_DEACTIVATED])->save());
    }

    public function test_create_rechecks_grant_and_event_inside_transaction(): void
    {
        $event = $this->event('Novi', $this->orgA);
        DB::commit();

        $result = $this->overlap(['create', 0, $event->id], $this->orgA, fn () => $this->revoke($this->modA, $this->orgA));
        $this->assertSame('RESULT:forbidden', $result);

        $this->grant($this->modA, $this->orgA);
        $result = $this->overlap(['create', 0, $event->id], $event, fn () => $event->fresh()
            ->forceFill(['organizer_id' => $this->orgB->id])->save());
        $this->assertSame('RESULT:forbidden', $result);

        $this->assertNull($event->fresh()->manifestation_id);
        $this->assertFalse(CulturalManifestation::query()->where('naziv', 'Konkurentna')->exists());
    }

    public function test_source_locked_while_waiting_rejects_move(): void
    {
        $target = $this->manifestation('Cilj', $this->orgA);
        $event = $this->event('Događaj', $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA, CulturalManifestation::STATUS_DRAFT, [$event], null, $this->modA);
        DB::commit();

        $result = $this->overlap(['move', $target->id, $event->id], $source, fn () => app(ManifestationLifecycle::class)
            ->submitForApproval($source->fresh(), $this->modA));

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame($source->id, $event->fresh()->manifestation_id);
    }

    public function test_event_moved_to_foreign_manifestation_while_waiting_is_forbidden(): void
    {
        [$target, $source, $event] = $this->scenario('move');
        $foreign = $this->manifestation('Tuđa', $this->orgB);

        $this->assertRaceDenied('move', $target, $event, $source, fn () => $this->writer
            ->moveEvent($foreign, $event->id, $this->editor));
    }

    public function test_revocation_waits_for_authorized_link_in_progress(): void
    {
        [$target, , $event] = $this->scenario('link');
        DB::commit();

        $result = $this->overlap(['revoke', 0, 0], $target, fn () => null, fn () => $this->writer
            ->linkEventAsModerator($target, $event->id, $this->modA, $this->orgA->id));

        $this->assertSame('RESULT:ok', $result);
        $this->assertSame($target->id, $event->fresh()->manifestation_id);
    }

    public function test_opposite_moderator_moves_do_not_deadlock(): void
    {
        $first = $this->event('Prvi', $this->orgA);
        $second = $this->event('Drugi', $this->orgA);
        $lower = $this->manifestation('Niža', $this->orgA, CulturalManifestation::STATUS_DRAFT, [$first]);
        $higher = $this->manifestation('Viša', $this->orgA, CulturalManifestation::STATUS_DRAFT, [$second]);
        DB::commit();

        $result = $this->overlap(['move', $lower->id, $second->id], $lower, fn () => $this->writer
            ->moveEventAsModerator($higher, $first->id, $this->modA, $this->orgA->id));

        $this->assertSame('RESULT:ok', $result);
        $this->assertSame($higher->id, $first->fresh()->manifestation_id);
        $this->assertSame($lower->id, $second->fresh()->manifestation_id);
    }

    public static function hiddenLinkRaces(): array
    {
        return [
            'povezivanje uz ručni period' => ['link', [5, 15], CulturalEventEntry::STATUS_DRAFT],
            'povezivanje uz automatski period' => ['link', null, CulturalEventEntry::STATUS_DRAFT],
            'premještanje uz ručni period' => ['move', [5, 15], CulturalEventEntry::STATUS_DRAFT],
            'povezivanje događaja na odobrenju' => ['link', [5, 15], CulturalEventEntry::STATUS_PENDING_APPROVAL],
        ];
    }

    public static function releasingStatuses(): array
    {
        return [
            'objavljen' => [CulturalEventEntry::STATUS_PUBLISHED],
            'odbijen' => [CulturalEventEntry::STATUS_REJECTED],
            'arhiviran' => [CulturalEventEntry::STATUS_ARCHIVED],
        ];
    }

    #[DataProvider('hiddenLinkRaces')]
    public function test_hidden_link_added_while_waiting_protects_period(string $action, ?array $period, string $status): void
    {
        $target = $this->manifestation('Cilj', $this->orgA, CulturalManifestation::STATUS_DRAFT, [], $period);
        $hidden = $this->event('Tajni', $this->orgB, $status);
        if ($action === 'move') {
            $hidden = $this->attach($hidden, $this->manifestation('Izvor', $this->orgB));
        }
        DB::commit();
        $expected = null;

        $result = $this->overlap(['period', $target->id, 0], $target, function () use ($action, $target, $hidden, &$expected): void {
            $action === 'move'
                ? $this->writer->moveEvent($target, $hidden->id, $this->editor)
                : $this->writer->linkEvent($target, $hidden->id, $this->editor);
            $expected = $this->snapshot();
        });

        $this->assertSame('RESULT:rejected:'.ModeratorManifestationPeriodGuard::MESSAGE, $result);
        $this->assertSame($expected, $this->snapshot());
        $this->assertSame($target->id, $hidden->fresh()->manifestation_id);
    }

    #[DataProvider('releasingStatuses')]
    public function test_status_decision_while_waiting_releases_period(string $status): void
    {
        $event = $this->event('Tuđi', $this->orgB, CulturalEventEntry::STATUS_PENDING_APPROVAL);
        $target = $this->manifestation('Cilj', $this->orgA, CulturalManifestation::STATUS_DRAFT, [$event], [5, 15]);
        DB::commit();

        // Stvarno odobravanje prvo zaključava Manifestaciju; direktna izmjena statusa ispituje bravu nad Događajem.
        $lock = $status === CulturalEventEntry::STATUS_PUBLISHED ? $target : $event;
        $result = $this->overlap(['period', $target->id, 0], $lock, fn () => match ($status) {
            CulturalEventEntry::STATUS_PUBLISHED => app(EventLifecycle::class)->approve($event->fresh(), $this->editor),
            CulturalEventEntry::STATUS_REJECTED => $event->fresh()->forceFill([
                'status' => $status, 'rejection_reason' => 'Razlog', 'rejected_at' => now(),
            ])->save(),
            default => $event->fresh()->forceFill([
                'status' => $status, 'archived_from_status' => CulturalEventEntry::STATUS_PUBLISHED,
            ])->save(),
        });

        $this->assertSame('RESULT:ok', $result);
        $this->assertSame($this->day(20), $target->fresh()->period_end->toDateString());
        $this->assertSame($target->id, $event->fresh()->manifestation_id);
    }

    public function test_draft_submitted_while_waiting_keeps_period_protected(): void
    {
        $event = $this->event('Tuđi', $this->orgB);
        $target = $this->manifestation('Cilj', $this->orgA, CulturalManifestation::STATUS_DRAFT, [$event], [5, 15]);
        DB::commit();
        $expected = null;

        $result = $this->overlap(['period', $target->id, 0], $target, function () use ($event, &$expected): void {
            app(EventLifecycle::class)->submitForApproval($event->fresh(), $this->modB);
            $expected = $this->snapshot();
        });

        $this->assertSame('RESULT:rejected:'.ModeratorManifestationPeriodGuard::MESSAGE, $result);
        $this->assertSame($expected, $this->snapshot());
    }

    public function test_hidden_link_waits_for_period_change_in_progress(): void
    {
        $target = $this->manifestation('Cilj', $this->orgA, CulturalManifestation::STATUS_DRAFT, [], [5, 15]);
        $hidden = $this->event('Tajni', $this->orgB);
        DB::commit();

        $result = $this->overlap(['editor_link', $target->id, $hidden->id], $target, fn () => null, fn () => $this->writer
            ->updateContentAsModerator($target, $this->modA, [
                'period_start' => $this->day(5),
                'period_end' => $this->day(20),
            ], $this->orgA->id));

        $this->assertSame('RESULT:ok', $result);
        $this->assertSame($this->day(20), $target->fresh()->period_end->toDateString());
        $this->assertSame($target->id, $hidden->fresh()->manifestation_id);
        $this->assertTrue((new ModeratorManifestationPeriodGuard($this->orgA->id))->protects($target));
    }

    /**
     * @return array{0: CulturalManifestation, 1: CulturalManifestation, 2: CulturalEventEntry}
     */
    private function scenario(string $action): array
    {
        $target = $this->manifestation('Cilj', $this->orgA);
        $source = $this->manifestation('Izvor', $this->orgA);
        $event = $this->event('Događaj', $this->orgA);
        if ($action !== 'link') {
            $event = $this->attach($event, $action === 'unlink' ? $target : $source);
        }

        return [$target, $source, $event];
    }

    private function assertRaceDenied(
        string $action,
        CulturalManifestation $target,
        CulturalEventEntry $event,
        Model $lock,
        callable $winner,
    ): void {
        DB::commit();
        $expected = null;

        $result = $this->overlap([$action, $target->id, $event->id], $lock, function () use ($winner, &$expected): void {
            $winner();
            $expected = $this->snapshot();
        });

        $this->assertSame('RESULT:forbidden', $result);
        $this->assertSame($expected, $this->snapshot());
    }

    private function snapshot(): string
    {
        return json_encode(array_map(
            fn (string $table) => DB::table($table)->orderBy('id')->get(),
            ['cultural_event_entries', 'cultural_manifestations', 'cultural_activity_records']
        ));
    }

    private function overlap(array $args, Model $lock, callable $winner, ?callable $beforeStart = null): string
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/kk_sec_002_link_concurrency.php'),
                ...array_map('strval', [...$args, $this->modA->id, $this->orgA->id])],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path()
        );
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 25);

        try {
            $this->assertSame('READY', trim((string) fgets($pipes[1])));
            DB::beginTransaction();
            $lock->newQuery()->whereKey($lock->getKey())->lockForUpdate()->firstOrFail();
            if ($beforeStart !== null) {
                $beforeStart();
            }
            fwrite($pipes[0], "GO\n");
            fflush($pipes[0]);
            $this->assertSame('ATTEMPT', trim((string) fgets($pipes[1])));
            usleep(400000);
            $this->assertTrue(proc_get_status($process)['running'], 'Drugi proces nije čekao bravu.');
            $winner();
            DB::commit();
            $result = trim((string) fgets($pipes[1]));
            $stderr = stream_get_contents($pipes[2]);
            $exit = proc_close($process);
            $process = null;
            $this->assertSame(0, $exit, $result.$stderr);

            return $result;
        } finally {
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }
    }
}
