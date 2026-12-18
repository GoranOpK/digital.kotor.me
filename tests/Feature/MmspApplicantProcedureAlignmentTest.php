<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CanonicalApplicantForm;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalInvestmentPlan;
use App\Models\CanonicalOutcome;
use App\Models\CommissionMember;
use App\Models\CommissionSession;
use App\Models\Competition;
use App\Models\EvaluationScore;
use App\Models\FinalApplicationClaim;
use App\Models\MmspDecisionDocument;
use App\Models\Role;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance as G;
use App\Services\Competitions\Commission\CanonicalCommissionSessionService;
use App\Services\Competitions\CompletenessAssessmentService;
use App\Services\Competitions\MmspDecisionDocumentStore;
use App\Services\Competitions\Outcome\CanonicalOutcomeService;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CanonicalLegalForm;
use App\Support\CanonicalSubsidyType as T;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Kn\Concerns\BuildsCanonicalCommission;
use Tests\TestCase;

class MmspApplicantProcedureAlignmentTest extends TestCase
{
    use BuildsCanonicalCommission;
    use RefreshDatabase;

    /** @var list<int> */
    private array $cleanupCompetitionIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('opstinakotor_digital_testing', (string) config('database.connections.mysql.database'));
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-09-10 10:00:00', 'Europe/Belgrade'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        if ($this->app) {
            foreach ($this->cleanupCompetitionIds as $id) {
                Storage::disk('local')->deleteDirectory(MmspDecisionDocumentStore::DIRECTORY.'/'.$id);
            }
        }

        parent::tearDown();
    }

    public function test_rejected_applicant_sees_the_saved_justification_and_opens_own_read_only_p3(): void
    {
        $ctx = $this->scoredCompetition(true);
        $rejected = $ctx['rejected'];
        $below = $ctx['below'];
        $winner = $ctx['winner'];
        $members = $ctx['members'];

        DB::table('applications')->where('id', $rejected->id)->update([
            'status' => 'rejected',
            'rejection_reason' => CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_COMMISSION_REJECTED],
        ]);
        $rejected->refresh();

        $beforeRanking = $this->snapshot($ctx['competition']);
        $early = $this->actingAs($rejected->user)
            ->get(route('evaluation.create', $rejected))
            ->assertOk();
        $early->assertSee('LISTA ZA OCJENJIVANJE PLANOVA ULAGANJA', false);
        $early->assertDontSee('name="criterion_1"', false);
        $early->assertDontSee('Sačuvaj ocjene', false);
        $early->assertDontSee('Interna napomena člana', false);
        $early->assertSee('—', false);
        $this->assertNull($ctx['competition']->fresh()->canonical_ranking_formed_at);
        $this->assertSame($beforeRanking, $this->snapshot($ctx['competition']));

        $this->actingAs($winner->user)
            ->get(route('evaluation.create', $winner))
            ->assertForbidden();
        $this->actingAs($winner->user)
            ->get(route('evaluation.create', $rejected))
            ->assertForbidden();
        $this->actingAs($rejected->user)
            ->post(route('evaluation.store', $rejected), $this->criteriaSumming(50) + ['scoring_confirmed' => '1'])
            ->assertForbidden();

        app(CanonicalIndividualScoringService::class)->recordCanonicalFinalScore(
            $below->fresh(),
            $members[G::ROLE_SPOLJASNJI]->user,
            $this->criteriaSumming(20),
            null,
            true
        );
        $this->assertTrue(app(CanonicalIndividualScoringService::class)->persistCanonicalPreliminaryRankingIfReady($ctx['competition']->fresh()));
        $this->confirmSession($ctx['competition'], $members, G::PURPOSE_FINAL_DECISION);

        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $support = app(CanonicalOutcomeService::class)->recordDraft($ctx['competition']->fresh(), $chair, $winner->id, [
            'decision' => 'support',
            'amount' => '1000',
            'justification' => 'Komisija odobrava 1.000 eura umjesto traženih 5.000 eura.',
            'remarks' => 'Interna napomena podrške.',
        ]);
        $this->assertTrue($support->succeeded, (string) $support->error);
        $reject = app(CanonicalOutcomeService::class)->recordDraft($ctx['competition']->fresh(), $chair, $rejected->id, [
            'decision' => 'reject',
            'justification' => 'Plan nije dovoljno razrađen za traženu subvenciju.',
            'remarks' => 'Interna napomena odbijanja.',
        ]);
        $this->assertTrue($reject->succeeded, (string) $reject->error);

        $rejected->refresh();
        $below->refresh();
        $this->assertSame('rejected', $rejected->status);
        $this->assertSame(CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_COMMISSION_REJECTED], $rejected->rejection_reason);
        $this->assertSame('rejected', $below->status);
        $this->assertSame(CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_BELOW_30], $below->rejection_reason);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $below->id)->value('justification'));

        $show = $this->actingAs($rejected->user)->get(route('applications.show', $rejected))->assertOk();
        $show->assertSee('Odbijena', false);
        $show->assertSee(route('evaluation.create', $rejected), false);
        $show->assertSee('Odbijeno odlukom Komisije', false);
        $show->assertSee('Plan nije dovoljno razrađen za traženu subvenciju.', false);
        $show->assertDontSee('Interna napomena odbijanja.', false);
        $show->assertDontSee('Interna napomena člana', false);
        $show->assertDontSee('data-testid="mmsp-final-ranking-link"', false);

        $belowShow = $this->actingAs($below->user)->get(route('applications.show', $below))->assertOk();
        $belowShow->assertSee('Konačna ocjena ispod 30 bodova', false);
        $belowShow->assertDontSee('Obrazloženje', false);
        $belowShow->assertDontSee('Plan nije dovoljno razrađen za traženu subvenciju.', false);

        $p3 = $this->actingAs($rejected->user)->get(route('evaluation.create', $rejected))->assertOk();
        $p3->assertSee('LISTA ZA OCJENJIVANJE PLANOVA ULAGANJA', false);
        $p3->assertSee('Prosječna ocjena', false);
        $p3->assertDontSee('name="criterion_1"', false);
        $p3->assertDontSee('Sačuvaj ocjene', false);
        $p3->assertDontSee('Interna napomena člana', false);
        $p3->assertDontSee('Interna napomena odbijanja.', false);
        $this->assertMatchesRegularExpression('/score-display">\s*3\s*</', $p3->getContent());

        $memberP3 = $this->actingAs($chair)->get(route('evaluation.create', $rejected))->assertOk();
        $memberP3->assertSee('Interna napomena člana', false);

        $this->actingAs($rejected->user)
            ->post(route('evaluation.store', $rejected), $this->criteriaSumming(50) + [
                'scoring_confirmed' => '1',
                'notes' => 'Pokušaj izmjene.',
            ])
            ->assertForbidden();
        $this->assertSame(
            'Interna napomena člana',
            EvaluationScore::query()->where('application_id', $rejected->id)->where('canonical_seat_no', 1)->value('notes')
        );
    }

    public function test_participant_reads_the_final_ranking_only_after_close_and_a_saved_decision(): void
    {
        $ctx = $this->finishedCompetition(false);
        $competition = $ctx['competition'];
        $participant = $ctx['rejected']->user;
        $outsider = User::factory()->create([
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($participant)
            ->get(route('applications.show', $ctx['rejected']))
            ->assertOk()
            ->assertDontSee('data-testid="mmsp-final-ranking-link"', false);
        $this->actingAs($participant)
            ->get(route('applications.mmsp-final-ranking', $competition))
            ->assertForbidden();

        $chair = $ctx['members'][G::ROLE_PREDSJEDNIK]->user;
        $this->actingAs($chair)
            ->post(route('evaluation.mmsp-decision.generate', $competition), $this->dates())
            ->assertRedirect();
        $this->actingAs($participant)
            ->get(route('applications.mmsp-final-ranking', $competition))
            ->assertForbidden();

        $this->actingAs($chair)
            ->post(route('evaluation.mmsp-decision.close', $competition))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('completed', $competition->fresh()->status);

        $this->actingAs($participant)
            ->get(route('applications.show', $ctx['rejected']))
            ->assertOk()
            ->assertSee('data-testid="mmsp-final-ranking-link"', false)
            ->assertSee('Konačna rang-lista Komisije', false);

        $before = $this->snapshot($competition);
        $ranking = $this->actingAs($participant)
            ->get(route('applications.mmsp-final-ranking', $competition))
            ->assertOk();
        $ranking->assertSee('Konačna rang-lista Komisije', false);
        $ranking->assertSee('Primjer DOO', false);
        $ranking->assertSee('✓ Dobitnik sredstava', false);
        $ranking->assertSee('Odbijena prijava', false);
        $ranking->assertSee('Ispod bodovnog praga', false);
        $ranking->assertSee('background: #d1fae5;', false);
        $ranking->assertSee('Plan nije dovoljno razrađen za traženu subvenciju.', false);
        $ranking->assertDontSee('Interna napomena odbijanja.', false);
        $ranking->assertDontSee('Interna napomena podrške.', false);
        $ranking->assertDontSee('Sačuvaj zaključak', false);
        $ranking->assertDontSee('data-testid="mmsp-decision-open"', false);
        $ranking->assertDontSee('name="justification"', false);
        $this->assertSame($before, $this->snapshot($competition));

        $p3Before = $this->snapshot($competition);
        $this->actingAs($participant)->get(route('evaluation.create', $ctx['rejected']))->assertOk();
        $this->assertSame($p3Before, $this->snapshot($competition));

        $this->actingAs($outsider)
            ->get(route('applications.mmsp-final-ranking', $competition))
            ->assertForbidden();
        $secretaryRanking = $this->actingAs($ctx['members'][G::ROLE_SEKRETAR]->user)
            ->get(route('applications.mmsp-final-ranking', $competition));
        $this->assertNotSame(200, $secretaryRanking->status());
        $secretaryRanking->assertDontSee('Konačna rang-lista Komisije', false);

        $youth = Competition::create([
            'title' => 'Poziv mladi '.uniqid(),
            'type' => 'omladinsko',
            'status' => 'completed',
            'year' => 2026,
            'budget' => 10000,
            'deadline_days' => 20,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-21',
            'published_at' => '2026-08-01 09:00:00',
        ]);
        $this->actingAs($participant)
            ->get(route('applications.mmsp-final-ranking', $youth))
            ->assertForbidden();
    }

    public function test_other_members_read_the_saved_chair_justification_without_editing(): void
    {
        $ctx = $this->scoredCompetition();
        $this->assertTrue(app(CanonicalIndividualScoringService::class)->persistCanonicalPreliminaryRankingIfReady($ctx['competition']->fresh()));
        $this->confirmSession($ctx['competition'], $ctx['members'], G::PURPOSE_FINAL_DECISION);
        $chair = $ctx['members'][G::ROLE_PREDSJEDNIK]->user;
        $secretary = $ctx['members'][G::ROLE_SEKRETAR]->user;
        $support = app(CanonicalOutcomeService::class)->recordDraft($ctx['competition']->fresh(), $chair, $ctx['winner']->id, [
            'decision' => 'support',
            'amount' => '1000',
            'justification' => 'Komisija odobrava 1.000 eura umjesto traženih 5.000 eura.',
            'remarks' => 'Interna napomena podrške.',
        ]);
        $this->assertTrue($support->succeeded, (string) $support->error);
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $ctx['competition']->id)->first());

        $before = $this->snapshot($ctx['competition']);
        $memberView = $this->actingAs($secretary)
            ->get(route('evaluation.mmsp-ranking', $ctx['competition']))
            ->assertOk();
        $memberView->assertSee('data-testid="mmsp-member-readonly-conclusions"', false);
        $memberView->assertSee('Komisija odobrava 1.000 eura umjesto traženih 5.000 eura.', false);
        $memberView->assertDontSee('Interna napomena podrške.', false);
        $memberView->assertDontSee('Sačuvaj zaključak', false);
        $memberView->assertDontSee('name="justification"', false);
        $this->assertSame($before, $this->snapshot($ctx['competition']));

        $this->actingAs($secretary)
            ->from(route('evaluation.mmsp-ranking', $ctx['competition']))
            ->post(route('evaluation.canonical-outcome.draft', [$ctx['competition'], $ctx['winner']]), [
                'decision' => 'support',
                'amount' => '500',
                'justification' => 'Pokušaj izmjene.',
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $ctx['competition']))
            ->assertSessionHasErrors(['canonical_outcome' => CanonicalOutcomeService::CHAIR_ONLY_MESSAGE]);
        $this->assertSame($before, $this->snapshot($ctx['competition']));

        $this->actingAs($chair)
            ->get(route('evaluation.mmsp-ranking', $ctx['competition']))
            ->assertOk()
            ->assertSee('Sačuvaj zaključak', false)
            ->assertDontSee('data-testid="mmsp-member-readonly-conclusions"', false);
    }

    public function test_application_phase_closes_at_the_deadline_and_commission_review_then_opens(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = Competition::create([
            'title' => 'Poziv MMSP rok '.uniqid(),
            'type' => CompetitionProfileResolver::TYPE_CANONICAL,
            'status' => 'published',
            'year' => 2026,
            'budget' => 10000,
            'deadline_days' => 20,
            'commission_id' => $commission->id,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-21',
            'published_at' => '2026-08-01 09:00:00',
        ]);
        $this->cleanupCompetitionIds[] = (int) $competition->id;
        $this->confirmOrdinarySession($competition);
        $application = $this->application($competition, '81234570', 'Rok DOO', 1);
        $deadline = $competition->fresh()->deadline;
        $this->assertSame('2026-08-21 23:59:59', $deadline->format('Y-m-d H:i:s'));

        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        foreach ([$deadline->copy()->subSecond(), $deadline->copy()] as $stillOpen) {
            Carbon::setTestNow($stillOpen);
            $competition->refresh();
            $this->assertTrue($competition->is_open);
            $this->assertFalse($competition->isApplicationDeadlinePassed());
            $this->assertSame(
                G::APPLICATION_DEADLINE_OPEN_MESSAGE,
                app(G::class)->commissionProcessBlockReason($competition)
            );
            $this->actingAs($chair)
                ->get(route('evaluation.index'))
                ->assertOk()
                ->assertDontSee($competition->title, false);
            $review = $this->actingAs($chair)
                ->get(route('evaluation.canonical-review.show', $application))
                ->assertOk();
            $review->assertSee(G::APPLICATION_DEADLINE_OPEN_MESSAGE, false);
            $review->assertDontSee('data-form="completeness"', false);
            $this->actingAs($chair)
                ->from(route('evaluation.canonical-review.show', $application))
                ->post(route('evaluation.completeness', $application), ['outcome' => 'complete'])
                ->assertRedirect()
                ->assertSessionHasErrors();
            $this->assertSame(0, \App\Models\ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->count());
            $blocked = app(CompletenessAssessmentService::class)->record(
                $application->fresh(),
                $chair,
                \App\Models\ApplicationCompletenessAssessment::COMPLETE
            );
            $this->assertFalse($blocked->succeeded);
            $this->assertSame(G::APPLICATION_DEADLINE_OPEN_MESSAGE, $blocked->error);
        }

        Carbon::setTestNow($deadline->copy()->addSecond());
        $competition->refresh();
        $this->assertFalse($competition->is_open);
        $this->assertTrue($competition->isApplicationDeadlinePassed());
        $this->assertNull(app(G::class)->commissionProcessBlockReason($competition->fresh()));
        $this->actingAs($chair)
            ->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee($competition->title, false)
            ->assertSee('Čeka provjeru potpunosti', false);
        $this->actingAs($chair)
            ->get(route('evaluation.canonical-review.show', $application))
            ->assertOk();
        $opened = app(CompletenessAssessmentService::class)->record(
            $application->fresh(),
            $members[G::ROLE_PREDSJEDNIK]->user,
            \App\Models\ApplicationCompletenessAssessment::COMPLETE
        );
        $this->assertTrue($opened->succeeded, (string) $opened->error);
    }

    public function test_chair_regenerates_the_word_decision_after_close_without_changing_final_results(): void
    {
        $ctx = $this->finishedCompetition(true);
        $competition = $ctx['competition'];
        $chair = $ctx['members'][G::ROLE_PREDSJEDNIK]->user;
        $member = $ctx['members'][G::ROLE_SEKRETAR]->user;

        $this->assertSame('completed', $competition->status);
        $before = $this->snapshot($competition);
        $first = MmspDecisionDocument::query()->where('competition_id', $competition->id)->firstOrFail();
        $firstBytes = Storage::disk('local')->get($first->storage_path);
        $this->assertIsString($firstBytes);

        $this->actingAs($chair)
            ->get(route('evaluation.mmsp-decision', $competition))
            ->assertOk()
            ->assertSee('data-testid="mmsp-decision-generate-form"', false)
            ->assertSee('data-testid="mmsp-decision-download"', false)
            ->assertDontSee('data-testid="mmsp-close-competition"', false);

        $this->actingAs($member)
            ->post(route('evaluation.mmsp-decision.generate', $competition), $this->dates())
            ->assertForbidden();

        $this->actingAs($chair)
            ->post(route('evaluation.mmsp-decision.generate', $competition), $this->dates())
            ->assertRedirect(route('evaluation.mmsp-decision', $competition));

        $this->assertSame(2, MmspDecisionDocument::query()->where('competition_id', $competition->id)->count());
        $this->assertSame($firstBytes, Storage::disk('local')->get($first->storage_path));
        $latest = MmspDecisionDocument::query()->where('competition_id', $competition->id)->orderByDesc('id')->firstOrFail();
        $this->assertNotSame($first->id, $latest->id);
        $download = $this->actingAs($chair)->get(route('evaluation.mmsp-decision.download', $competition))->assertOk();
        $this->assertSame($latest->content_sha256, hash_file('sha256', $download->baseResponse->getFile()->getPathname()));
        $this->assertSame($before, $this->snapshot($competition));
        $this->assertSame('completed', $competition->fresh()->status);
    }

    /**
     * @return array{competition: Competition, members: array<string, CommissionMember>, winner: Application, rejected: Application, below: Application}
     */
    private function scoredCompetition(bool $leaveOneScoreOpen = false): array
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = Competition::create([
            'title' => 'Poziv MMSP '.uniqid(),
            'type' => CompetitionProfileResolver::TYPE_CANONICAL,
            'status' => 'published',
            'year' => 2026,
            'budget' => 10000,
            'deadline_days' => 20,
            'commission_id' => $commission->id,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-21',
            'published_at' => '2026-08-01 09:00:00',
        ]);
        $this->cleanupCompetitionIds[] = (int) $competition->id;
        $this->confirmOrdinarySession($competition);

        $winner = $this->application($competition, '81234567', 'Primjer DOO', 1);
        $rejected = $this->application($competition, '81234568', 'Drugi DOO', 2);
        $below = $this->application($competition, '81234569', 'Treći DOO', 3);

        foreach ([$winner, $rejected, $below] as $application) {
            $this->assertTrue(
                app(CompletenessAssessmentService::class)
                    ->record($application, $members[G::ROLE_PREDSJEDNIK]->user, \App\Models\ApplicationCompletenessAssessment::COMPLETE)
                    ->succeeded
            );
        }
        $this->confirmSession($competition, $members, G::PURPOSE_INTERVIEW);

        $scoring = app(CanonicalIndividualScoringService::class);
        foreach ([$winner->id => 40, $rejected->id => 36, $below->id => 20] as $applicationId => $total) {
            $application = Application::query()->findOrFail($applicationId);
            foreach ([G::ROLE_PREDSJEDNIK, G::ROLE_SEKRETAR, G::ROLE_SPOLJASNJI] as $role) {
                if ($leaveOneScoreOpen && $application->id === $below->id && $role === G::ROLE_SPOLJASNJI) {
                    continue;
                }
                $scoring->recordCanonicalFinalScore(
                    $application->fresh(),
                    $members[$role]->user,
                    $this->criteriaSumming($total),
                    $role === G::ROLE_PREDSJEDNIK ? 'Interna napomena člana' : null,
                    true
                );
            }
        }

        return [
            'competition' => $competition->fresh(),
            'members' => $members,
            'winner' => $winner->fresh(),
            'rejected' => $rejected->fresh(),
            'below' => $below->fresh(),
        ];
    }

    /**
     * @return array{competition: Competition, members: array<string, CommissionMember>, winner: Application, rejected: Application, below: Application}
     */
    private function finishedCompetition(bool $close): array
    {
        $ctx = $this->scoredCompetition();
        $this->assertTrue(app(CanonicalIndividualScoringService::class)->persistCanonicalPreliminaryRankingIfReady($ctx['competition']->fresh()));
        $this->confirmSession($ctx['competition'], $ctx['members'], G::PURPOSE_FINAL_DECISION);
        $chair = $ctx['members'][G::ROLE_PREDSJEDNIK]->user;
        $support = app(CanonicalOutcomeService::class)->recordDraft($ctx['competition']->fresh(), $chair, $ctx['winner']->id, [
            'decision' => 'support',
            'amount' => '1000',
            'justification' => 'Komisija odobrava 1.000 eura umjesto traženih 5.000 eura.',
            'remarks' => 'Interna napomena podrške.',
        ]);
        $this->assertTrue($support->succeeded, (string) $support->error);
        $reject = app(CanonicalOutcomeService::class)->recordDraft($ctx['competition']->fresh(), $chair, $ctx['rejected']->id, [
            'decision' => 'reject',
            'justification' => 'Plan nije dovoljno razrađen za traženu subvenciju.',
            'remarks' => 'Interna napomena odbijanja.',
        ]);
        $this->assertTrue($reject->succeeded, (string) $reject->error);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $ctx['competition']->id)->first());

        if ($close) {
            $this->actingAs($chair)
                ->post(route('evaluation.mmsp-decision.generate', $ctx['competition']), $this->dates())
                ->assertRedirect();
            $this->actingAs($chair)
                ->post(route('evaluation.mmsp-decision.close', $ctx['competition']))
                ->assertRedirect()
                ->assertSessionHas('success');
        }

        $ctx['competition'] = $ctx['competition']->fresh();
        $ctx['winner'] = $ctx['winner']->fresh();
        $ctx['rejected'] = $ctx['rejected']->fresh();
        $ctx['below'] = $ctx['below']->fresh();

        return $ctx;
    }

    private function application(Competition $competition, string $pib, string $company, int $number): Application
    {
        $owner = User::factory()->create([
            'email' => 'podnosilac-'.uniqid().'@example.test',
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $owner->id,
            'applicant_type' => 'doo',
            'business_stage' => 'razvoj',
            'status' => 'submitted',
            'business_plan_name' => 'Plan '.$company,
            'founder_name' => 'Ana Anić',
            'doo_name' => $company,
            'pib' => $pib,
            'submitted_at' => now(),
            'redni_broj' => $number,
        ]);
        CanonicalApplicantForm::query()->create([
            'application_id' => $application->id,
            'legal_form' => CanonicalLegalForm::DRUSTVO,
            'subsidy_type' => T::AUTHENTIC_LOCAL,
            'person_name' => 'Ana Anić',
            'company_name' => $company,
            'address' => 'Njegoševa 1',
            'activity_code' => '56.10',
            'employee_count' => 2,
            'bank_account' => '510-0000000000001-11',
            'phone' => '067000000',
            'email' => 'p1@example.test',
            'registration_date' => '2020-03-15',
            'accuracy_confirmed_at' => now(),
        ]);
        FinalApplicationClaim::query()->create([
            'user_id' => $owner->id,
            'competition_id' => $competition->id,
            'application_id' => $application->id,
            'claimed_at' => now(),
            'subsidy_type' => T::AUTHENTIC_LOCAL,
            'beneficiary_pib' => $pib,
            'beneficiary_slot' => 1,
        ]);
        (new CanonicalInvestmentPlan)->forceFill([
            'application_id' => $application->id,
            'subsidy_type' => T::AUTHENTIC_LOCAL,
            'total_investment' => '5000.00',
            'own_contribution' => '0.00',
            'expected_subsidy' => '5000.00',
            'expense_lines' => [['cost_type' => 'oprema', 'description' => 'Oprema', 'amount' => '5000.00']],
            'frozen_at' => now(),
        ])->save();

        return $application->fresh();
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function confirmSession(Competition $competition, array $members, string $purpose): void
    {
        $service = app(CanonicalCommissionSessionService::class);
        $result = $service->record(
            $competition,
            $members[G::ROLE_PREDSJEDNIK]->user,
            $purpose,
            $purpose === G::PURPOSE_FINAL_DECISION ? CarbonImmutable::now() : now(),
            [
                $members[G::ROLE_PREDSJEDNIK]->id => G::ATTENDANCE_IN_PERSON,
                $members[G::ROLE_SEKRETAR]->id => G::ATTENDANCE_IN_PERSON,
                $members[G::ROLE_SPOLJASNJI]->id => G::ATTENDANCE_REMOTE,
            ],
        );
        $this->assertTrue($result->succeeded, (string) $result->error);
        $session = CommissionSession::query()->findOrFail($result->recordId);
        $confirm = $service->confirm($session, $members[G::ROLE_PREDSJEDNIK]->user);
        $this->assertTrue($confirm->succeeded, (string) $confirm->error);
    }

    /**
     * @return array<string, int>
     */
    private function criteriaSumming(int $total): array
    {
        $base = intdiv($total, 10);
        $remainder = $total % 10;
        $criteria = [];
        foreach (range(1, 10) as $criterion) {
            $criteria["criterion_{$criterion}"] = $base + ($criterion <= $remainder ? 1 : 0);
        }

        return $criteria;
    }

    /**
     * @return array{first_session_date: string, second_session_date: string, third_session_date: string}
     */
    private function dates(): array
    {
        return [
            'first_session_date' => '2026-08-25',
            'second_session_date' => '2026-09-01',
            'third_session_date' => '2026-09-05',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Competition $competition): array
    {
        $applications = Application::query()
            ->where('competition_id', $competition->id)
            ->orderBy('id')
            ->get(['id', 'status', 'approved_amount', 'rejection_reason', 'final_score', 'final_score_calc', 'ranking_position'])
            ->map(fn (Application $application) => $application->only([
                'id', 'status', 'approved_amount', 'rejection_reason', 'final_score', 'final_score_calc', 'ranking_position',
            ]))
            ->all();
        $scores = EvaluationScore::query()
            ->whereIn('application_id', Application::query()->where('competition_id', $competition->id)->pluck('id'))
            ->orderBy('id')
            ->get(['id', 'criterion_1', 'criterion_2', 'criterion_3', 'criterion_4', 'criterion_5', 'criterion_6', 'criterion_7', 'criterion_8', 'criterion_9', 'criterion_10', 'notes', 'completed_at'])
            ->map(function (EvaluationScore $score) {
                $row = $score->only([
                    'id', 'criterion_1', 'criterion_2', 'criterion_3', 'criterion_4', 'criterion_5', 'criterion_6', 'criterion_7', 'criterion_8', 'criterion_9', 'criterion_10', 'notes',
                ]);
                $row['completed_at'] = optional($score->completed_at)?->toDateTimeString();

                return $row;
            })
            ->all();
        $outcomes = CanonicalOutcome::query()
            ->where('competition_id', $competition->id)
            ->orderBy('id')
            ->get(['id', 'decision', 'approved_amount', 'rejection_reason', 'justification', 'remarks', 'confirmed_at', 'final_ranking_id'])
            ->map(function (CanonicalOutcome $outcome) {
                $row = $outcome->only([
                    'id', 'decision', 'approved_amount', 'rejection_reason', 'justification', 'remarks', 'final_ranking_id',
                ]);
                $row['confirmed_at'] = optional($outcome->confirmed_at)?->toDateTimeString();

                return $row;
            })
            ->all();
        $ranking = CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first();

        return [
            'status' => $competition->fresh()->status,
            'closed_at' => optional($competition->fresh()->closed_at)?->toDateTimeString(),
            'ranking_formed_at' => optional($competition->fresh()->canonical_ranking_formed_at)?->toDateTimeString(),
            'applications' => $applications,
            'scores' => $scores,
            'outcomes' => $outcomes,
            'final_ranking' => $ranking === null ? null : [
                'id' => $ranking->id,
                'finalized_at' => optional($ranking->finalized_at)?->toDateTimeString(),
                'total_approved' => $ranking->total_approved,
            ],
        ];
    }
}
