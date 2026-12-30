<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventChangeProposalLifecycle;
use App\Services\CulturalEventDomain\EventChangeProposalWriter;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Stvarne konkurentne InnoDB transakcije na izolovanoj test bazi.
 * Uzastopni upisi u jednoj konekciji nisu dokaz.
 */
class CulturalManifestationPeriodConcurrencyTest extends TestCase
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
            'organizers' => (int) CulturalOrganizer::query()->max('id'),
            'requests' => (int) CulturalOrganizerCreationRequest::query()->max('id'),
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
        $proposalIds = CulturalEventChangeProposal::query()->whereIn('event_entry_id', $eventIds)->pluck('id');
        DB::table('cultural_activity_records')->whereIn('actor_user_id', $this->userIds)->delete();
        DB::table('cultural_event_change_proposal_occurrences')->whereIn('proposal_id', $proposalIds)->delete();
        CulturalEventChangeProposal::query()->whereIn('id', $proposalIds)->delete();
        CulturalOccurrence::query()->whereIn('event_entry_id', $eventIds)->delete();
        CulturalEventEntry::query()->whereIn('id', $eventIds)->delete();
        CulturalManifestation::query()->where('id', '>', $this->baseline['manifestations'])->delete();
        CulturalModeratorAuthorization::query()->whereIn('user_id', $this->userIds)->delete();
        CulturalOrganizer::query()->where('id', '>', $this->baseline['organizers'])->delete();
        CulturalOrganizerCreationRequest::query()->where('id', '>', $this->baseline['requests'])->delete();
        CulturalCategory::query()->where('id', '>', $this->baseline['categories'])->delete();
        User::query()->where('id', '>', $this->baseline['users'])->delete();
        DB::beginTransaction();
        parent::tearDown();
    }

    public function test_period_narrow_and_occurrence_update_cannot_both_commit_inconsistently(): void
    {
        $event = $this->draftOnPublished('2027-06-15', '2027-06-01', '2027-06-30');
        $manifestationId = (int) $event->manifestation_id;
        $occurrence = $event->occurrences()->first();
        $this->publishFixtures();

        $result = $this->overlap(
            ['occurrence', (string) $occurrence->id, '2027-07-01'],
            function () use ($manifestationId): void {
                app(ManifestationWriter::class)->updateContent(
                    CulturalManifestation::query()->findOrFail($manifestationId),
                    $this->editor,
                    ['period_start' => '2027-06-01', 'period_end' => '2027-06-20']
                );
            },
            $manifestationId
        );

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame('2027-06-15', $occurrence->fresh()->datum->toDateString());
        $this->assertSame('2027-06-20', CulturalManifestation::query()->findOrFail($manifestationId)->period_end->toDateString());
    }

    public function test_opposite_moves_lock_manifestations_in_id_order_without_deadlock(): void
    {
        [$lower, $higher, $fromLower, $fromHigher] = $this->twoPublishedManifestations();
        $this->publishFixtures();

        $result = $this->overlap(
            ['move', (string) $fromHigher->id, (string) $lower->id, (string) $this->editor->id],
            function () use ($higher, $fromLower): void {
                app(ManifestationWriter::class)->moveEvent($higher, $fromLower->id, $this->editor);
            },
            (int) $lower->id
        );

        $this->assertSame('RESULT:ok', $result);
        $this->assertSame($higher->id, $fromLower->fresh()->manifestation_id);
        $this->assertSame($lower->id, $fromHigher->fresh()->manifestation_id);
    }

    public function test_proposal_approval_waits_for_period_lock_and_then_rejects(): void
    {
        [$proposal, $manifestation, $occurrence] = $this->pendingProposalMovingOutside();
        $this->publishFixtures();

        $result = $this->overlap(
            ['approve', (string) $proposal->id, (string) $this->editor->id],
            function () use ($manifestation): void {
                app(ManifestationWriter::class)->updateContent($manifestation->fresh(), $this->editor, [
                    'period_start' => '2027-06-01',
                    'period_end' => '2027-06-20',
                ]);
            },
            (int) $manifestation->id
        );

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame('2027-06-15', $occurrence->fresh()->datum->toDateString());
        $this->assertSame('2027-06-20', $manifestation->fresh()->period_end->toDateString());
    }

    public function test_archive_waits_and_rechecks_after_period_extension(): void
    {
        $event = $this->publishedEvent('2020-01-01');
        $manifestation = app(ManifestationWriter::class)->createDraft($this->editor, [
            'naziv' => 'Arhiva',
            'event_entry_ids' => [$event->id],
            'period_start' => '2020-01-01',
            'period_end' => '2020-01-01',
        ]);
        $manifestation = app(ManifestationLifecycle::class)->publishDirectly($manifestation, $this->editor);
        $this->publishFixtures();

        $result = $this->overlap(
            ['archive', (string) $manifestation->id],
            function () use ($manifestation): void {
                app(ManifestationWriter::class)->updateContent($manifestation->fresh(), $this->editor, [
                    'period_start' => '2020-01-01',
                    'period_end' => '2027-12-31',
                ]);
            },
            (int) $manifestation->id
        );

        $this->assertStringStartsWith('RESULT:rejected:', $result);
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $manifestation->fresh()->status);
        $this->assertSame('2027-12-31', $manifestation->fresh()->period_end->toDateString());
    }

    private function publishFixtures(): void
    {
        DB::commit();
    }

    /**
     * @param  list<string>  $workerArgs
     */
    private function overlap(array $workerArgs, callable $winner, int $lockManifestationId): string
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, base_path('tests/Support/cr005_period_concurrency.php'), ...$workerArgs],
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
            $this->assertTrue(proc_get_status($process)['running'], 'Drugi proces nije čekao bravu.');
            $winner();
            DB::commit();
            $result = trim((string) fgets($pipes[1]));
            $stderr = stream_get_contents($pipes[2]);
            $exit = proc_close($process);
            $process = null;
            $this->assertSame(0, $exit, $stderr);
            $this->assertStringStartsWith('RESULT:', $result, $stderr);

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

    private function draftOnPublished(string $date, string $start, string $end): CulturalEventEntry
    {
        $anchor = $this->publishedEvent('2027-06-10');
        $manifestation = app(ManifestationWriter::class)->createDraft($this->editor, [
            'naziv' => 'Zaključana',
            'event_entry_ids' => [$anchor->id],
            'period_start' => $start,
            'period_end' => $end,
        ]);
        $manifestation = app(ManifestationLifecycle::class)->publishDirectly($manifestation, $this->editor);
        $draft = $this->draftEvent($date);
        app(ManifestationWriter::class)->linkEvent($manifestation, $draft->id, $this->editor);

        return $draft->fresh(['occurrences']);
    }

    /**
     * @return array{0: CulturalManifestation, 1: CulturalManifestation, 2: CulturalEventEntry, 3: CulturalEventEntry}
     */
    private function twoPublishedManifestations(): array
    {
        $lowerAnchor = $this->publishedEvent('2027-06-10');
        $lowerMoving = $this->publishedEvent('2027-06-12');
        $lower = app(ManifestationLifecycle::class)->publishDirectly(
            app(ManifestationWriter::class)->createDraft($this->editor, [
                'naziv' => 'Niža',
                'event_entry_ids' => [$lowerAnchor->id, $lowerMoving->id],
                'period_start' => '2027-01-01',
                'period_end' => '2027-12-31',
            ]),
            $this->editor
        );
        $higherAnchor = $this->publishedEvent('2027-06-11');
        $higherMoving = $this->publishedEvent('2027-06-13');
        $higher = app(ManifestationLifecycle::class)->publishDirectly(
            app(ManifestationWriter::class)->createDraft($this->editor, [
                'naziv' => 'Viša',
                'event_entry_ids' => [$higherAnchor->id, $higherMoving->id],
                'period_start' => '2027-01-01',
                'period_end' => '2027-12-31',
            ]),
            $this->editor
        );

        return [$lower, $higher, $lowerMoving, $higherMoving];
    }

    /**
     * @return array{0: CulturalEventChangeProposal, 1: CulturalManifestation, 2: CulturalOccurrence}
     */
    private function pendingProposalMovingOutside(): array
    {
        $moderator = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->userIds[] = $moderator->id;
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $moderator->id,
            'proposed_moderator_is_submitter' => false,
            'proposed_naziv' => 'Org CR005',
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);
        $organizer = CulturalOrganizer::create([
            'naziv' => 'Org CR005',
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $moderator->id,
            'organizer_id' => $organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
            'activated_at' => now(),
        ]);
        CulturalOrganizerContext::set($moderator, $organizer->id);

        $category = CulturalCategory::create([
            'naziv' => 'Kategorija prijedloga',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Prijedlog',
            'category_id' => $category->id,
            'organizer_id' => $organizer->id,
        ]);
        $occurrence = app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2027-06-15',
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), \Tests\Support\CulturalEventSubmitActor::forEntry($entry->fresh()));
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor);
        $entry = $entry->fresh();

        $manifestation = app(ManifestationLifecycle::class)->publishDirectly(
            app(ManifestationWriter::class)->createDraft($this->editor, [
                'naziv' => 'MF prijedlog',
                'event_entry_ids' => [$entry->id],
                'period_start' => '2027-06-01',
                'period_end' => '2027-06-30',
            ]),
            $this->editor
        );
        $proposal = app(EventChangeProposalWriter::class)->createFromPublished($entry, $moderator);
        app(EventChangeProposalWriter::class)->upsertOccurrenceUpdateOp($proposal, $moderator, $occurrence, [
            'datum' => '2027-07-01',
            'cjelodnevno' => true,
        ]);
        $proposal = app(EventChangeProposalLifecycle::class)->submit($proposal->fresh(), $moderator);

        return [$proposal, $manifestation, $occurrence->fresh()];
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
        $writeDate = $this->writableOccurrenceDate($date);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => $writeDate,
            'cjelodnevno' => true,
        ]);
        if ($writeDate !== $date) {
            $entry->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();
        }

        return $entry->fresh(['occurrences']);
    }

    private function publishedEvent(string $date): CulturalEventEntry
    {
        $writeDate = $this->writableOccurrenceDate($date);
        $entry = $this->draftEvent($writeDate);
        $published = app(EventLifecycle::class)
            ->publishDirectly($entry, $this->editor)
            ->fresh(['occurrences']);
        if ($writeDate !== $date) {
            $published->occurrences()->firstOrFail()->forceFill(['datum' => $date])->save();
        }

        return $published->fresh(['occurrences']);
    }

    private function writableOccurrenceDate(string $date): string
    {
        $probe = new CulturalOccurrence([
            'datum' => $date,
            'cjelodnevno' => true,
        ]);

        return $probe->isExpiredAt(now('Europe/Belgrade'))
            ? now('Europe/Belgrade')->addDays(30)->toDateString()
            : $date;
    }
}
