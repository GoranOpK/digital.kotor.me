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
use App\Services\CulturalEventDomain\ModeratorEventCreateFormGuard;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr016ModeratorDirectSubmitConcurrencyTest extends TestCase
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
        $this->organizer = $this->makeOrganizer('CR016 race org');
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
        DB::table('cache')->where('key', 'like', '%kk:moderator-create-form:%')->delete();
        DB::table('cache_locks')->where('key', 'like', '%kk:moderator-create-form:%')->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_two_overlapping_submit_requests_of_the_same_form_create_one_event(): void
    {
        $category = CulturalCategory::create([
            'naziv' => 'CR016 race',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $token = app(ModeratorEventCreateFormGuard::class)->issue($this->moderator);
        DB::commit();

        $payload = json_encode([
            'event' => [
                'naslov' => 'CR016 race',
                'opis' => null,
                'organizer_id' => $this->organizer->id,
                'organizer_manual_name' => null,
                'category_id' => $category->id,
                'tag_ids' => [],
            ],
            'occurrences' => [[
                'datum' => now()->addDays(8)->toDateString(),
                'cjelodnevno' => true,
            ]],
            'propose_featured' => true,
        ], JSON_THROW_ON_ERROR);

        [$first, $second] = $this->race($token, $payload, true);

        $this->assertTrue(
            str_starts_with($first, 'RESULT:ok:') && str_starts_with($second, 'RESULT:ok:'),
            $first.' | '.$second
        );

        $events = CulturalEventEntry::query()->where('naslov', 'CR016 race')->get();
        $this->assertCount(1, $events);
        $entry = $events->first();
        $this->assertTrue($entry->isPendingApproval());
        $this->assertTrue($entry->featuredProposalIsPending());
        $this->assertSame(1, CulturalOccurrence::query()->where('event_entry_id', $entry->id)->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_01, $entry->id))->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_02, $entry->id))->count());
    }

    public function test_two_forms_with_identical_content_can_create_two_events_concurrently(): void
    {
        $category = CulturalCategory::create([
            'naziv' => 'CR016 two forms',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $tokenA = app(ModeratorEventCreateFormGuard::class)->issue($this->moderator);
        $tokenB = app(ModeratorEventCreateFormGuard::class)->issue($this->moderator);
        DB::commit();

        $payload = json_encode([
            'event' => [
                'naslov' => 'CR016 isti sadrzaj',
                'opis' => null,
                'organizer_id' => $this->organizer->id,
                'organizer_manual_name' => null,
                'category_id' => $category->id,
                'tag_ids' => [],
            ],
            'occurrences' => [[
                'datum' => now()->addDays(9)->toDateString(),
                'cjelodnevno' => true,
            ]],
        ], JSON_THROW_ON_ERROR);

        $first = $this->startWorker($tokenA, $payload, true);
        $second = $this->startWorker($tokenB, $payload, true);
        $this->go($first);
        $this->go($second);
        $resultA = $this->finish($first);
        $resultB = $this->finish($second);

        $this->assertTrue(str_starts_with($resultA, 'RESULT:ok:'), $resultA);
        $this->assertTrue(str_starts_with($resultB, 'RESULT:ok:'), $resultB);
        $this->assertSame(2, CulturalEventEntry::query()->where('naslov', 'CR016 isti sadrzaj')->count());
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function race(string $token, string $payload, bool $submit): array
    {
        $first = $this->startWorker($token, $payload, $submit);
        $second = $this->startWorker($token, $payload, $submit);
        $this->go($first);
        $this->go($second);

        return [$this->finish($first), $this->finish($second)];
    }

    /**
     * @return array{0: resource, 1: array<int, resource>}
     */
    private function startWorker(string $token, string $payload, bool $submit): array
    {
        $pipes = [];
        $process = proc_open(
            [
                PHP_BINARY,
                base_path('tests/Support/cr016_moderator_direct_submit_concurrency.php'),
                'create',
                $token,
                (string) $this->moderator->id,
                $payload,
                $submit ? '1' : '0',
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
