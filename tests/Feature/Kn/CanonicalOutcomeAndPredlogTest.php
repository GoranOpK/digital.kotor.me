<?php

namespace Tests\Feature\Kn;

use App\Models\Application;
use App\Models\ApplicationCompletenessAssessment;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalFinalRankingSignature;
use App\Models\CanonicalInvestmentPlan;
use App\Models\CanonicalOutcome;
use App\Models\CanonicalPredlog;
use App\Models\CanonicalTieResolution;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\CommissionSession;
use App\Models\Competition;
use App\Models\FinalApplicationClaim;
use App\Models\Role;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance as G;
use App\Services\Competitions\Commission\CanonicalCommissionMembershipService;
use App\Services\Competitions\Commission\CanonicalCommissionSessionService;
use App\Services\Competitions\CompletenessAssessmentService;
use App\Services\Competitions\Outcome\CanonicalAllocationPolicy as A;
use App\Services\Competitions\Outcome\CanonicalAmountCapPolicy;
use App\Services\Competitions\Outcome\CanonicalOutcomeService;
use App\Services\Competitions\Decision\MmspDecisionCloseService;
use App\Services\Competitions\MmspDecisionProposalGate;
use App\Services\Competitions\Outcome\CanonicalPredlogService;
use App\Services\Competitions\Outcome\CanonicalTieResolutionService;
use App\Services\Competitions\ProcessWriteResult;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CanonicalSubsidyType as T;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Kn\Concerns\BuildsCanonicalCommission;
use Tests\TestCase;

/**
 * KN-SYNC-008 — canonical MMSP third session, outcome per application, čl.19 amounts,
 * one support per PIB, shared-rank scarcity resolution, atomic confirmation, 3/3 signatures
 * and the private Predlog foundation.
 */
class CanonicalOutcomeAndPredlogTest extends TestCase
{
    use BuildsCanonicalCommission;
    use RefreshDatabase;

    private const CANONICAL = CompetitionProfileResolver::TYPE_CANONICAL;

    private int $pibCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-09-10 10:00:00', 'Europe/Belgrade'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // A — third session

    public function test_a_third_session_requires_formed_ranking_and_confirmed_interview(): void
    {
        [, $members, $competition] = $this->rankedCompetition([['scores' => [40, 40, 40]]], thirdSession: false, formRanking: false);

        $this->assertNull($competition->fresh()->canonical_ranking_formed_at);
        $result = $this->recordThirdSession($competition, $members);
        $this->assertSame(CanonicalCommissionSessionService::RANKING_BEFORE_FINAL_MESSAGE, $result->error);
    }

    public function test_a_outcome_requires_confirmed_full_third_session_and_chair(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([['scores' => [40, 40, 40]]], thirdSession: false);

        $nonChair = app(CanonicalOutcomeService::class)->recordDraft($competition, $members[G::ROLE_SEKRETAR]->user, $apps[0]->id, ['decision' => 'support', 'amount' => '1000']);
        $this->assertSame(CanonicalOutcomeService::CHAIR_ONLY_MESSAGE, $nonChair->error);

        $partial = app(CanonicalCommissionSessionService::class)->record($competition, $members[G::ROLE_PREDSJEDNIK]->user, G::PURPOSE_FINAL_DECISION, now(), [
            $members[G::ROLE_PREDSJEDNIK]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SEKRETAR]->id => G::ATTENDANCE_ELECTRONIC,
            $members[G::ROLE_SPOLJASNJI]->id => null,
        ]);
        $this->assertTrue($partial->succeeded, (string) $partial->error);
        $session = CommissionSession::query()->findOrFail($partial->recordId);
        $this->assertSame(CommissionSession::TYPE_THIRD, $session->session_type);
        $confirm = app(CanonicalCommissionSessionService::class)->confirm($session, $members[G::ROLE_PREDSJEDNIK]->user);
        $this->assertSame(G::FULL_ATTENDANCE_MESSAGE, $confirm->error);

        $this->assertTrue($this->draft($competition, $members, $apps[0], 'support', '1000', null, 'Iznos je manji od tražene subvencije.')->succeeded);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
    }

    public function test_a_non_chair_cannot_record_outcome_or_confirm(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([['scores' => [40, 40, 40]]]);
        $service = app(CanonicalOutcomeService::class);

        $this->assertSame(CanonicalOutcomeService::CHAIR_ONLY_MESSAGE,
            $service->recordDraft($competition, $members[G::ROLE_SEKRETAR]->user, $apps[0]->id, ['decision' => 'support', 'amount' => '1000'])->error);
        $this->assertSame(CanonicalOutcomeService::CHAIR_ONLY_MESSAGE, $service->confirm($competition, $members[G::ROLE_SPOLJASNJI]->user)->error);
    }

    public function test_a_late_third_session_is_recorded_with_warning_and_does_not_block(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([['scores' => [40, 40, 40]]], thirdSession: false);

        Carbon::setTestNow(Carbon::parse('2026-09-18 10:00:00', 'Europe/Belgrade'));
        $result = $this->recordThirdSession($competition, $members);
        $this->assertTrue($result->succeeded, (string) $result->error);
        $this->assertSame(CanonicalCommissionSessionService::LATE_THIRD_SESSION_WARNING, $result->warning);
        $session = CommissionSession::query()->findOrFail($result->recordId);
        $this->assertTrue((bool) $session->late);
        $this->assertTrue(app(CanonicalCommissionSessionService::class)->confirm($session, $members[G::ROLE_PREDSJEDNIK]->user)->succeeded);

        $this->assertTrue($this->draft($competition, $members, $apps[0], 'support', '1000', null, 'Iznos je manji od tražene subvencije.')->succeeded);
        $confirm = $this->confirm($competition, $members);
        $this->assertTrue($confirm->succeeded, (string) $confirm->error);
    }

    // B — below 30

    public function test_b_below_30_is_rejected_on_formation_and_exact_30_completes_the_final_ranking(): void
    {
        [, $members, $competition, [$below, $exact]] = $this->rankedCompetition([
            ['scores' => [30, 30, 29]],
            ['scores' => [30, 30, 30]],
        ]);
        $below->refresh();
        $exact->refresh();
        $this->assertSame('29.6666666666', (string) $below->final_score_calc);
        $this->assertSame('30.0000000000', (string) $exact->final_score_calc);
        $this->assertSame('rejected', $below->status);
        $this->assertSame(CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_BELOW_30], $below->rejection_reason);
        $this->assertSame('submitted', $exact->status);

        $automatic = CanonicalOutcome::query()->where('application_id', $below->id)->firstOrFail();
        $this->assertSame(CanonicalOutcome::REJECT, $automatic->decision);
        $this->assertSame(CanonicalOutcome::REASON_BELOW_30, $automatic->rejection_reason);
        $this->assertNull($automatic->confirmed_at);
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());

        $this->assertSame(CanonicalOutcomeService::BELOW_THRESHOLD_AUTOMATIC_MESSAGE, $this->draft($competition, $members, $below, 'support', '100')->error);
        $this->assertSame(CanonicalOutcomeService::BELOW_THRESHOLD_AUTOMATIC_MESSAGE, $this->draft($competition, $members, $below, 'reject', null, CanonicalOutcome::REASON_COMMISSION_REJECTED, 'Obrazloženje')->error);
        $this->assertSame(CanonicalOutcomeService::BELOW_THRESHOLD_AUTOMATIC_MESSAGE, $this->draft($competition, $members, $below, 'reject', null, CanonicalOutcome::REASON_BELOW_30)->error);
        $this->assertNull($automatic->fresh()->justification);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $exact, 'reject', null, CanonicalOutcome::REASON_BELOW_30)->error);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $exact->id)->first());
        try {
            DB::transaction(function () use ($competition, $members, $exact) {
                $recorded = $this->draft($competition, $members, $exact, 'reject', null, CanonicalOutcome::REASON_BELOW_30, 'Obrazloženje');
                $this->assertTrue($recorded->succeeded, (string) $recorded->error);
                $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $exact->id)->value('rejection_reason'));
                throw new \RuntimeException('rollback-exact-30-rejection-check');
            });
            $this->fail('Provjera odbijanja tačnih 30 bodova mora biti poništena.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('rollback-exact-30-rejection-check', $exception->getMessage());
        }
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $exact->id)->first());

        $this->assertTrue($this->draft($competition, $members, $exact, 'support', '2000')->succeeded);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $this->assertNotNull($automatic->fresh()->confirmed_at);
        $this->assertTrue($this->confirm($competition, $members)->succeeded);

        $belowFresh = $below->fresh();
        $this->assertSame('rejected', $belowFresh->status);
        $this->assertSame('29.6666666666', (string) $belowFresh->final_score_calc);
        $this->assertSame('29.67', (string) $belowFresh->final_score);
        $this->assertSame(2, (int) $belowFresh->ranking_position);
        $this->assertSame('approved', $exact->fresh()->status);

        $rankingBefore = CanonicalFinalRanking::query()->where('competition_id', $competition->id)->firstOrFail()->getAttributes();
        $outcomesBefore = CanonicalOutcome::query()->orderBy('id')->get()->map->getAttributes()->all();
        $applicationsBefore = Application::query()->orderBy('id')->get()->map->getAttributes()->all();
        app(CanonicalIndividualScoringService::class)->persistCanonicalPreliminaryRankingIfReady($competition->fresh());
        app(CanonicalOutcomeService::class)->recordAutomaticBelowThresholdRejections($competition->fresh());
        $this->assertSame($rankingBefore, CanonicalFinalRanking::query()->where('competition_id', $competition->id)->firstOrFail()->getAttributes());
        $this->assertSame($outcomesBefore, CanonicalOutcome::query()->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertSame($applicationsBefore, Application::query()->orderBy('id')->get()->map->getAttributes()->all());
    }

    // C — caps

    public function test_c_legal_maximum_is_min_of_20_percent_budget_and_type_share_of_frozen_p2_total(): void
    {
        $caps = app(CanonicalAmountCapPolicy::class);

        $this->assertSame('800.00', $caps->legalMaximum('10000.00', T::AUTHENTIC_LOCAL, '1000.00'));
        $this->assertSame('500.00', $caps->legalMaximum('10000.00', T::INNOVATIVE, '1000.00'));
        $this->assertSame('500.00', $caps->legalMaximum('10000.00', T::DIGITALIZATION, '1000.00'));
        $this->assertSame('2000.00', $caps->legalMaximum('10000.00', T::AUTHENTIC_LOCAL, '5000.00'));
        $this->assertSame('2000.00', $caps->legalMaximum('10000.00', T::INNOVATIVE, '4000.00'));
        $this->assertSame('2000.01', $caps->budgetCap('10000.05'));
        $this->assertSame('166.66', $caps->investmentCap(T::INNOVATIVE, '333.33'));
        $this->assertSame('266.66', $caps->investmentCap(T::AUTHENTIC_LOCAL, '333.33'));
        $this->assertNull($caps->legalMaximum('10000.00', 'ostalo', '1000.00'));
        $this->assertNull($caps->legalMaximum('10000.00', T::INNOVATIVE, null));
        $this->assertNull($caps->legalMaximum('10000.00', T::INNOVATIVE, '0.00'));
    }

    public function test_c_amounts_above_cap_zero_negative_and_manipulated_are_rejected(): void
    {
        [, $members, $competition, [$app]] = $this->rankedCompetition([
            ['scores' => [40, 40, 40], 'type' => T::AUTHENTIC_LOCAL, 'total' => '1000.00'],
        ]);

        $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_ABOVE_CAP_MESSAGE, $this->draft($competition, $members, $app, 'support', '800.01')->error);
        $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_NOT_POSITIVE_MESSAGE, $this->draft($competition, $members, $app, 'support', '0')->error);
        $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_NOT_POSITIVE_MESSAGE, $this->draft($competition, $members, $app, 'support', '0.00')->error);
        foreach (['-5', '1e3', '800.001', 'abc', '', null, '99999999999999'] as $bad) {
            $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_INVALID_MESSAGE, $this->draft($competition, $members, $app, 'support', $bad)->error, var_export($bad, true));
        }
        $this->assertSame(A::REJECT_AMOUNT_MESSAGE, $this->draft($competition, $members, $app, 'reject', '100', CanonicalOutcome::REASON_COMMISSION_REJECTED, 'x')->error);
        $this->assertSame(0, CanonicalOutcome::query()->count());

        $this->assertTrue($this->draft($competition, $members, $app, 'support', '800,00')->succeeded);
        $this->assertSame('800.00', (string) CanonicalOutcome::query()->firstOrFail()->approved_amount);
    }

    public function test_c_support_requires_frozen_p2_basis(): void
    {
        [, $members, $competition, [$app]] = $this->rankedCompetition([['scores' => [40, 40, 40], 'frozen' => false]]);

        $this->assertSame(CanonicalAmountCapPolicy::BASIS_MISSING_MESSAGE, $this->draft($competition, $members, $app, 'support', '100')->error);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $app, 'reject', null, CanonicalOutcome::REASON_INSUFFICIENT_FUNDS)->error);
        $this->assertTrue($this->draft($competition, $members, $app, 'reject', null, CanonicalOutcome::REASON_COMMISSION_REJECTED, 'Nedostaje P2.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $app->id)->value('rejection_reason'));
    }

    // D — total budget

    public function test_d_exact_budget_exhaustion_is_allowed_and_overspend_is_blocked(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->sixDistinct());
        $byRank = $this->byRank($apps);

        foreach (range(1, 5) as $rank) {
            $this->assertTrue($this->draft($competition, $members, $byRank[$rank], 'support', '2000.00')->succeeded, "rank {$rank}");
        }
        $this->assertSame(A::BUDGET_EXCEEDED_MESSAGE, $this->draft($competition, $members, $byRank[6], 'support', '0.01')->error);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $byRank[6], 'reject', null)->error);
        $rejected = $this->draft($competition, $members, $byRank[6], 'reject', null, null, 'Nema preostalih sredstava.');
        $this->assertTrue($rejected->succeeded, (string) $rejected->error);
        $this->assertSame(CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, CanonicalOutcome::query()->where('application_id', $byRank[6]->id)->value('rejection_reason'));
        $ranking = CanonicalFinalRanking::query()->firstOrFail();
        $this->assertSame('10000.00', (string) $ranking->total_approved);
        $this->assertSame('10000.00', (string) $ranking->budget);
        $this->assertSame(CanonicalOutcomeService::ALREADY_CONFIRMED_MESSAGE, $this->draft($competition, $members, $byRank[6], 'support', '100.00')->error);

        $approvedBefore = Application::query()->where('competition_id', $competition->id)->orderBy('id')->pluck('approved_amount', 'id')->all();
        DB::table('canonical_outcomes')->where('application_id', $byRank[6]->id)->update([
            'decision' => CanonicalOutcome::SUPPORT, 'approved_amount' => '100.00', 'rejection_reason' => null,
        ]);
        $this->assertSame(A::BUDGET_EXCEEDED_MESSAGE, $this->confirm($competition, $members)->error);
        $this->assertSame($approvedBefore, Application::query()->where('competition_id', $competition->id)->orderBy('id')->pluck('approved_amount', 'id')->all());
        $this->assertSame('10000.00', (string) $ranking->fresh()->total_approved);

        DB::table('canonical_outcomes')->where('application_id', $byRank[6]->id)->update([
            'decision' => CanonicalOutcome::REJECT, 'approved_amount' => null, 'rejection_reason' => CanonicalOutcome::REASON_INSUFFICIENT_FUNDS,
        ]);
        $again = $this->confirm($competition, $members);
        $this->assertTrue($again->succeeded, (string) $again->error);
        $this->assertSame($approvedBefore, Application::query()->where('competition_id', $competition->id)->orderBy('id')->pluck('approved_amount', 'id')->all());
        $this->assertSame('10000.00', (string) $ranking->fresh()->total_approved);
        $this->assertSame('10000.00', (string) $ranking->fresh()->budget);
    }

    public function test_d_residual_stays_unused_and_insufficient_funds_needs_real_scarcity(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [40, 40, 40]],
            ['scores' => [45, 45, 45]],
            ['scores' => [42, 42, 42]],
        ]);
        $byRank = $this->byRank($apps);

        $this->assertSame(A::REDUCED_AMOUNT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $byRank[1], 'support', '1500.00')->error);
        $this->assertTrue($this->draft($competition, $members, $byRank[1], 'support', '1500.00', null, 'Djelimična podrška.')->succeeded);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $byRank[2], 'reject', null)->error);
        $this->assertTrue($this->draft($competition, $members, $byRank[2], 'reject', null, CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, 'Komisija odbija iako sredstva pokrivaju zakonski maksimum.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $byRank[2]->id)->value('rejection_reason'));
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());

        $this->assertSame(CanonicalOutcomeService::DECISION_LOCKED_MESSAGE, $this->draft($competition, $members, $byRank[2], 'support', '1999.99', null, 'Podrška je gotovo jednaka traženoj subvenciji.')->error);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $byRank[2]->id)->value('approved_amount'));
        $this->assertTrue($this->draft($competition, $members, $byRank[3], 'support', '2000')->succeeded);
        $this->assertSame('3500.00', (string) CanonicalFinalRanking::query()->firstOrFail()->total_approved);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $byRank[2]->id)->value('rejection_reason'));
    }

    // E — two applications, one beneficiary

    public function test_e_same_pib_both_qualify_only_one_supported_other_stays_ranked(): void
    {
        $owner = $this->applicant();
        [, $members, $competition, [$first, $second]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'owner' => $owner, 'pib' => '71234567', 'type' => T::AUTHENTIC_LOCAL],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234567', 'type' => T::INNOVATIVE],
        ]);
        $this->assertSame([1, 2], [(int) $first->fresh()->ranking_position, (int) $second->fresh()->ranking_position]);

        $this->assertTrue($this->draft($competition, $members, $first, 'support', '2000')->succeeded);
        $this->assertSame(A::DUPLICATE_SUPPORT_MESSAGE, $this->draft($competition, $members, $second, 'support', '2000')->error);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $second, 'reject', null)->error);
        $this->assertTrue($this->draft($competition, $members, $second, 'reject', null, CanonicalOutcome::REASON_COMMISSION_REJECTED, 'Druga prijava istog PIB-a je podržana.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT, CanonicalOutcome::query()->where('application_id', $second->id)->value('rejection_reason'));
        $this->assertTrue($this->confirm($competition, $members)->succeeded);

        $this->assertSame('approved', $first->fresh()->status);
        $this->assertSame('rejected', $second->fresh()->status);
        $this->assertSame(2, (int) $second->fresh()->ranking_position);
        $this->assertSame(2, Application::query()->where('competition_id', $competition->id)->count());
        $this->assertSame(CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT], $second->fresh()->rejection_reason);
    }

    public function test_two_unresolved_applications_of_the_same_pib_reserve_funds_once(): void
    {
        $owner = $this->applicant();
        [, , $competition, $apps] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'owner' => $owner, 'pib' => '71234570', 'type' => T::AUTHENTIC_LOCAL],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234570', 'type' => T::INNOVATIVE],
            ['scores' => [35, 35, 35], 'type' => T::DIGITALIZATION],
        ]);

        $this->assertSame([1, 2, 3], array_map(fn (Application $application) => (int) $application->fresh()->ranking_position, $apps));
        $this->assertSame(0, CanonicalOutcome::query()->where('competition_id', $competition->id)->count());

        $position = app(CanonicalOutcomeService::class)->fundingPosition($competition);
        $this->assertSame('10000.00', $position['available'][$apps[0]->id]);
        $this->assertSame('8000.00', $position['available'][$apps[1]->id]);
        $this->assertSame('8000.00', $position['available'][$apps[2]->id]);
    }

    public function test_e_commission_may_explicitly_choose_the_lower_ranked_application_of_the_same_pib(): void
    {
        $owner = $this->applicant();
        [, $members, $competition, [$first, $second]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'owner' => $owner, 'pib' => '71234568', 'type' => T::AUTHENTIC_LOCAL],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234568', 'type' => T::DIGITALIZATION],
        ]);

        $this->assertSame(A::BETTER_SAME_PIB_UNRESOLVED_MESSAGE, $this->draft($competition, $members, $second, 'support', '2000')->error);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $first, 'reject', null)->error);
        $this->assertTrue($this->draft($competition, $members, $first, 'reject', null, CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT, 'Komisija bira lošije rangiranu prijavu.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $first->id)->value('rejection_reason'));
        $this->assertStringStartsWith(A::INCOMPLETE_MESSAGE, (string) $this->confirm($competition, $members)->error);
        $this->assertTrue($this->draft($competition, $members, $second, 'support', '2000')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $first->id)->value('rejection_reason'));
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $this->assertSame(['rejected', 'approved'], [$first->fresh()->status, $second->fresh()->status]);
    }

    public function test_e_duplicate_reason_requires_a_supported_sibling(): void
    {
        [, $members, $competition, [$only]] = $this->rankedCompetition([['scores' => [40, 40, 40]]]);

        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $only, 'reject', null, CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT)->error);
        $this->assertTrue($this->draft($competition, $members, $only, 'reject', null, CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT, 'Nema druge podržane prijave.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $only->id)->value('rejection_reason'));
        $this->assertTrue($this->confirm($competition, $members)->succeeded);
    }

    // F — rank order

    public function test_f_funding_follows_rank_and_id_is_never_a_priority(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->sixDistinct());
        $byRank = $this->byRank($apps);
        $this->assertGreaterThan($byRank[6]->id, $byRank[1]->id);

        $position = app(CanonicalOutcomeService::class)->fundingPosition($competition);
        $this->assertSame('0.00', $position['available'][$byRank[6]->id]);
        $this->assertSame(A::BUDGET_EXCEEDED_MESSAGE, $this->draft($competition, $members, $byRank[6], 'support', '0.01')->error);

        foreach (range(1, 4) as $rank) {
            $this->assertTrue($this->draft($competition, $members, $byRank[$rank], 'support', '2000')->succeeded);
        }
        $this->assertSame(A::BUDGET_EXCEEDED_MESSAGE, $this->draft($competition, $members, $byRank[6], 'support', '2000')->error);
        $this->assertTrue($this->draft($competition, $members, $byRank[5], 'reject', null, CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, 'Sredstva pokrivaju zakonski maksimum ove prijave.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $byRank[5]->id)->value('rejection_reason'));
        $this->assertTrue($this->draft($competition, $members, $byRank[6], 'support', '2000')->succeeded);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
    }

    public function test_f_commission_rejection_of_a_better_rank_allows_funding_the_next(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->sixDistinct());
        $byRank = $this->byRank($apps);

        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $byRank[1], 'reject', null, CanonicalOutcome::REASON_COMMISSION_REJECTED)->error);
        $this->draft($competition, $members, $byRank[1], 'reject', null, CanonicalOutcome::REASON_COMMISSION_REJECTED, 'Plan nije održiv.');
        foreach (range(2, 6) as $rank) {
            $this->draft($competition, $members, $byRank[$rank], 'support', '2000');
        }
        $this->assertTrue($this->confirm($competition, $members)->succeeded);
    }

    // G — true tie / shared rank

    public function test_g_shared_rank_is_preserved_and_whole_group_funding_needs_no_resolution(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [45, 45, 45]],
            ['scores' => [42, 42, 42]],
            ['scores' => [42, 42, 42]],
            ['scores' => [40, 40, 40]],
        ]);
        $this->assertSame([1, 2, 2, 4], array_map(fn (Application $a) => (int) $a->fresh()->ranking_position, $apps));
        $position = app(CanonicalOutcomeService::class)->fundingPosition($competition);
        $this->assertSame($position['available'][$apps[1]->id], $position['available'][$apps[2]->id]);
        $this->assertSame('8000.00', $position['available'][$apps[1]->id]);

        foreach ($apps as $app) {
            $this->draft($competition, $members, $app, 'support', '2000');
        }
        $this->assertTrue($this->confirm($competition, $members)->succeeded);
        $this->assertSame([1, 2, 2, 4], array_map(fn (Application $a) => (int) $a->fresh()->ranking_position, $apps));
        $this->assertSame(0, CanonicalTieResolution::query()->count());
    }

    public function test_g_business_stage_gives_no_priority_at_the_boundary(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->boundaryTie('započinjanje', 'razvoj'), thirdSession: false, interviewSession: false);
        [$starter, $razvoj] = [$apps[4], $apps[5]];
        $this->fundTopFour($competition, $members, $apps);

        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $starter, 'reject', null, CanonicalOutcome::REASON_INSUFFICIENT_FUNDS)->error);
        $this->assertTrue($this->draft($competition, $members, $starter, 'reject', null, null, 'Komisija odbija jednu od izjednačenih prijava.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $starter->id)->value('rejection_reason'));

        $result = $this->draft($competition, $members, $razvoj, 'support', '2000', justification: 'Komisija je podržala razvoj na osnovu razmotrenih planova.');
        $this->assertTrue($result->succeeded, (string) $result->error);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $starter->id)->value('rejection_reason'));
        $this->assertSame(['rejected', 'approved'], [$starter->fresh()->status, $razvoj->fresh()->status]);
        $this->assertSame([5, 5], [(int) $starter->fresh()->ranking_position, (int) $razvoj->fresh()->ranking_position]);
        $this->assertSame(0, CanonicalTieResolution::query()->where('competition_id', $competition->id)->count());
        $this->assertFalse(CommissionSession::query()->where('competition_id', $competition->id)->whereIn('session_type', [CommissionSession::TYPE_SECOND, CommissionSession::TYPE_THIRD])->exists());
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->firstOrFail()->final_decision_session_id);
    }

    // H — justified individual conclusions without electronic voting

    public function test_h_boundary_tie_requires_justification_and_not_electronic_votes(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->boundaryTie('razvoj', 'razvoj'), thirdSession: false, interviewSession: false);
        [$a, $b] = [$apps[4], $apps[5]];
        $this->fundTopFour($competition, $members, $apps);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $a, 'reject', null)->error);
        $this->assertTrue($this->draft($competition, $members, $a, 'reject', null, null, 'Sredstva nijesu dovoljna za obje prijave; Komisija je obrazložila izbor.')->succeeded);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $a->id)->value('rejection_reason'));

        $result = $this->draft($competition, $members, $b, 'support', '2000');
        $this->assertTrue($result->succeeded, (string) $result->error);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $a->id)->value('rejection_reason'));
        $this->assertSame(['rejected', 'approved'], [$a->fresh()->status, $b->fresh()->status]);
        $this->assertSame([5, 5], [(int) $a->fresh()->ranking_position, (int) $b->fresh()->ranking_position]);
        $this->assertSame(0, CanonicalTieResolution::query()->where('competition_id', $competition->id)->count());
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $this->assertFalse($this->draft($competition, $members, $a, 'support', '1000')->succeeded);
    }

    public function test_h_boundary_tie_can_share_remaining_budget_without_votes(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->boundaryTie(null, null), thirdSession: false, interviewSession: false);
        [$a, $b] = [$apps[4], $apps[5]];
        $this->fundTopFour($competition, $members, $apps);
        $this->assertTrue($this->draft($competition, $members, $a, 'support', '1200', justification: 'Komisija je utvrdila djelimičnu podršku.')->succeeded);
        $result = $this->draft($competition, $members, $b, 'support', '801', justification: 'Djelimična podrška.');
        $this->assertSame(A::BUDGET_EXCEEDED_MESSAGE, $result->error);
        $result = $this->draft($competition, $members, $b, 'support', '800');
        $this->assertSame(A::REDUCED_AMOUNT_JUSTIFICATION_REQUIRED_MESSAGE, $result->error);
        $this->assertTrue($this->draft($competition, $members, $b, 'support', '800', justification: 'Komisija je raspodijelila ostatak sredstava.')->succeeded);
        $this->assertSame(['approved', 'approved'], [$a->fresh()->status, $b->fresh()->status]);
        $this->assertSame([5, 5], [(int) $a->fresh()->ranking_position, (int) $b->fresh()->ranking_position]);
        $this->assertSame('10000.00', (string) CanonicalFinalRanking::query()->where('competition_id', $competition->id)->firstOrFail()->total_approved);
        $this->assertSame(0, CanonicalTieResolution::query()->where('competition_id', $competition->id)->count());
    }

    public function test_h_retired_voting_cannot_create_proposals_or_change_existing_votes(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->boundaryTie('razvoj', 'razvoj'), thirdSession: false, interviewSession: false);
        [$a, $b] = [$apps[4], $apps[5]];
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $ties = app(CanonicalTieResolutionService::class);
        $this->assertSame(CanonicalTieResolutionService::VOTING_RETIRED_MESSAGE, $ties->propose($competition, $chair->user, 5, [$a->id, $b->id], [$b->id])->error);
        $this->assertSame(0, CanonicalTieResolution::query()->where('competition_id', $competition->id)->count());

        // An existing historic record is preserved, not used as a prerequisite for new outcomes.
        $resolution = CanonicalTieResolution::query()->create([
            'competition_id' => $competition->id,
            'shared_rank' => 5,
            'tied_application_ids' => [$a->id, $b->id],
            'selected_application_ids' => [$a->id],
            'status' => CanonicalTieResolution::PROPOSED,
            'proposed_by_member_id' => $chair->id,
        ]);
        $before = $resolution->getAttributes();
        $this->assertSame(CanonicalTieResolutionService::VOTING_RETIRED_MESSAGE, $ties->vote($resolution, $chair->user, true)->error);
        $this->assertSame(0, $resolution->votes()->count());

        $this->fundTopFour($competition, $members, $apps);
        $this->draft($competition, $members, $a, 'reject', null, CanonicalOutcome::REASON_TIE_BOUNDARY_NOT_SELECTED, 'Komisija je obrazložila izbor.');
        $this->assertTrue($this->draft($competition, $members, $b, 'support', '2000', justification: 'Komisija je obrazložila podršku.')->succeeded);
        $after = $resolution->fresh()->getAttributes();
        $canonicalize = static function (array $attributes): array {
            foreach (['tied_application_ids', 'selected_application_ids'] as $column) {
                if (! array_key_exists($column, $attributes)) {
                    continue;
                }
                $value = $attributes[$column];
                if (is_array($value)) {
                    $attributes[$column] = json_encode($value);
                    continue;
                }
                if (! is_string($value)) {
                    continue;
                }
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $attributes[$column] = json_encode($decoded);
                }
            }

            return $attributes;
        };
        $beforeState = $canonicalize($before);
        $afterState = $canonicalize($after);
        $keys = array_keys($beforeState + $afterState);
        sort($keys);
        $align = static function (array $attributes) use ($keys): array {
            $aligned = [];
            foreach ($keys as $key) {
                $aligned[$key] = array_key_exists($key, $attributes) ? $attributes[$key] : null;
            }

            return $aligned;
        };
        $this->assertSame($align($beforeState), $align($afterState));
        $this->assertSame(0, $resolution->votes()->count());
    }

    // I — outcome completeness / draft

    public function test_i_first_conclusion_sets_applicant_status_and_confirmation_requires_complete_outcome(): void
    {
        [, $members, $competition, [$a, $b]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45]],
            ['scores' => [40, 40, 40]],
        ]);

        $this->assertTrue($this->draft($competition, $members, $a, 'support', '2000', null, null, 'Interna napomena')->succeeded);
        $this->assertSame(['approved', '2000.00', null], [$a->fresh()->status, (string) $a->fresh()->approved_amount, $a->fresh()->rejection_reason]);
        $this->assertStringStartsWith(A::INCOMPLETE_MESSAGE, (string) $this->confirm($competition, $members)->error);
        $this->assertSame(['approved', 'submitted'], [$a->fresh()->status, $b->fresh()->status]);
        $this->assertSame(0, CanonicalFinalRanking::query()->count());
        $this->assertNotNull(CanonicalOutcome::query()->firstOrFail()->confirmed_at);
        $this->assertSame('approved', $a->fresh()->status);

        $foreign = $this->rankedCompetition([['scores' => [40, 40, 40]]])[3][0];
        $this->assertSame(CanonicalOutcomeService::NOT_RANKED_MESSAGE, $this->draft($competition, $members, $foreign, 'support', '100')->error);
        $this->assertSame(A::DECISION_INVALID_MESSAGE, $this->draft($competition, $members, $b, 'approve', '100')->error);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $b, 'reject', null, 'nepoznat')->error);
        $ignored = $this->draft($competition, $members, $b, 'reject', null, 'nepoznat', 'Komisija odbija prijavu.');
        $this->assertTrue($ignored->succeeded, (string) $ignored->error);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, CanonicalOutcome::query()->where('application_id', $b->id)->value('rejection_reason'));
    }

    public function test_chair_conclusion_publishes_applicant_status_without_opening_the_final_phase(): void
    {
        $owners = [$this->applicant(), $this->applicant(), $this->applicant(), $this->applicant()];
        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [50, 50, 50], 'owner' => $owners[0]],
            ['scores' => [40, 40, 40], 'owner' => $owners[1]],
            ['scores' => [35, 35, 35], 'owner' => $owners[2]],
            ['scores' => [32, 32, 32], 'owner' => $owners[3]],
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $reason = CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_COMMISSION_REJECTED];
        $frozen = Application::query()->whereIn('id', collect($apps)->pluck('id'))->orderBy('id')->get()
            ->mapWithKeys(fn (Application $application) => [$application->id => [
                (string) $application->final_score_calc,
                (string) $application->final_score,
                (int) $application->ranking_position,
            ]])->all();

        foreach ($apps as $index => $application) {
            $this->actingAs($owners[$index])->get(route('applications.show', $application))
                ->assertOk()
                ->assertSee('U obradi')
                ->assertDontSee('Odobreni iznos')
                ->assertDontSee('Razlog odbijanja');
        }
        $this->actingAs($this->applicant())->get(route('applications.show', $apps[0]))->assertForbidden();

        $this->assertTrue($this->draft($competition, $members, $apps[0], 'support', '1000', null, 'Iznos je manji od tražene subvencije.')->succeeded);
        $this->assertSame(['approved', '1000.00', null], [$apps[0]->fresh()->status, (string) $apps[0]->fresh()->approved_amount, $apps[0]->fresh()->rejection_reason]);
        $this->assertSame('1000.00', (string) CanonicalOutcome::query()->where('application_id', $apps[0]->id)->value('approved_amount'));
        $this->assertSame('1000.00', app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh())['supported']);
        $this->assertSame(0, CanonicalFinalRanking::query()->count());
        $this->actingAs($owners[0])->get(route('applications.show', $apps[0]))
            ->assertOk()
            ->assertSee('Odobrena')
            ->assertSee('Odobreni iznos')
            ->assertSee('1.000,00 €')
            ->assertDontSee('Razlog odbijanja');
        $this->assertPrematureFinalPhaseStaysClosed($competition, $members, $apps[0], $chair);

        $this->assertTrue($this->draft($competition, $members, $apps[1], 'reject', null, null, 'Komisija odbija prijavu.')->succeeded);
        $this->assertSame(['rejected', null, $reason], [$apps[1]->fresh()->status, $apps[1]->fresh()->approved_amount, $apps[1]->fresh()->rejection_reason]);
        $this->assertSame('1000.00', app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh())['supported']);
        $this->actingAs($owners[1])->get(route('applications.show', $apps[1]))
            ->assertOk()
            ->assertSee('Odbijena')
            ->assertSee('Razlog odbijanja')
            ->assertSee($reason)
            ->assertDontSee('Odobreni iznos');

        $this->assertTrue($this->draft($competition, $members, $apps[2], 'support', '1500', null, 'Iznos je manji od tražene subvencije.')->succeeded);
        $this->assertSame('approved', $apps[2]->fresh()->status);
        $this->assertSame('1500.00', (string) $apps[2]->fresh()->approved_amount);
        $this->assertSame('2500.00', app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh())['supported']);
        $this->assertSame(0, CanonicalFinalRanking::query()->count());
        $this->assertScoresAndRanksUnchanged($frozen);
        $this->actingAs($chair)->get(route('evaluation.create', $apps[0]))->assertOk()->assertSee('LISTA ZA OCJENJIVANJE PLANOVA ULAGANJA');
        $this->actingAs($chair)->get(route('evaluation.index'))->assertOk()->assertSee(route('evaluation.create', $apps[0]), false);

        $originalRank = (int) $apps[2]->fresh()->ranking_position;
        DB::table('applications')->where('id', $apps[2]->id)->update(['ranking_position' => 1]);
        $failed = $this->draft($competition, $members, $apps[3], 'support', '500', null, 'Iznos je manji od tražene subvencije.');
        $this->assertSame(CanonicalOutcomeService::RANKING_CHANGED_MESSAGE, $failed->error);
        $this->assertSame('submitted', $apps[3]->fresh()->status);
        $this->assertNull($apps[3]->fresh()->approved_amount);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $apps[3]->id)->first());
        $this->assertSame(0, CanonicalFinalRanking::query()->count());
        $this->assertSame('approved', $apps[0]->fresh()->status);
        $this->assertSame('1000.00', (string) $apps[0]->fresh()->approved_amount);
        $this->assertSame('rejected', $apps[1]->fresh()->status);
        $this->assertSame('approved', $apps[2]->fresh()->status);
        $this->assertSame('1500.00', (string) $apps[2]->fresh()->approved_amount);
        $this->assertSame('2500.00', app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh())['supported']);
        $this->actingAs($owners[3])->get(route('applications.show', $apps[3]))->assertOk()->assertSee('U obradi')->assertDontSee('Odobreni iznos');

        DB::table('applications')->where('id', $apps[2]->id)->update(['ranking_position' => $originalRank]);
        $completed = $this->draft($competition, $members, $apps[3], 'support', '500', null, 'Iznos je manji od tražene subvencije.');
        $this->assertTrue($completed->succeeded, (string) $completed->error);
        $ranking = CanonicalFinalRanking::query()->where('competition_id', $competition->id)->firstOrFail();
        $this->assertSame('3000.00', (string) $ranking->total_approved);
        $this->assertSame('3000.00', app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh())['supported']);
        $this->assertSame('3000.00', number_format((float) Application::query()->where('competition_id', $competition->id)->where('status', 'approved')->sum('approved_amount'), 2, '.', ''));
        $this->assertSame('approved', $apps[3]->fresh()->status);
        $this->assertSame('500.00', (string) $apps[3]->fresh()->approved_amount);
        $this->assertNull(app(MmspDecisionProposalGate::class)->denyReason($competition->fresh(), $chair));
        $this->actingAs($owners[3])->get(route('applications.show', $apps[3]))
            ->assertOk()
            ->assertSee('Odobrena')
            ->assertSee('500,00 €');
        $this->assertScoresAndRanksUnchanged($frozen);
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function assertPrematureFinalPhaseStaysClosed(Competition $competition, array $members, Application $application, User $chair): void
    {
        $this->assertSame(
            MmspDecisionProposalGate::RANKING_NOT_FINAL_MESSAGE,
            app(MmspDecisionProposalGate::class)->denyReason($competition->fresh(), $chair)
        );
        $this->actingAs($chair)->post(route('evaluation.mmsp-decision.generate', $competition), [
            'first_session_date' => '2026-09-01',
            'second_session_date' => '2026-09-02',
            'third_session_date' => '2026-09-03',
        ])->assertForbidden();
        $this->actingAs($chair)->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.mmsp-decision.close', $competition))
            ->assertRedirect()
            ->assertSessionHasErrors(['error' => MmspDecisionCloseService::OUTCOMES_MESSAGE]);
        $this->assertSame('published', $competition->fresh()->status);
        $this->actingAs($application->user)->get(route('contracts.generate', $application))->assertForbidden();
        $this->actingAs($application->user)->post(route('contracts.store', $application))->assertForbidden();
        $this->actingAs($application->user)->get(route('reports.create', $application))->assertForbidden();
        $this->actingAs($application->user)->get(route('reports.create-financial', $application))->assertForbidden();
        $this->assertSame(
            CanonicalOutcomeService::DECISION_LOCKED_MESSAGE,
            $this->draft($competition, $members, $application, 'support', '1000', null, 'Iznos je manji od tražene subvencije.')->error
        );
        $this->assertSame('1000.00', (string) $application->fresh()->approved_amount);
        $this->assertTrue($application->fresh()->isApplicantContentWriteLocked());
        $this->actingAs($application->user)->put(route('applications.canonical-p1.update', $application), [])->assertForbidden();

        try {
            app(CanonicalIndividualScoringService::class)->recordCanonicalFinalScore(
                $application->fresh(),
                $members[G::ROLE_PREDSJEDNIK]->user,
                $this->criteriaSumming(50),
                null,
                true
            );
            $this->fail('Ponovno bodovanje mora ostati zabranjeno.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertSame(CanonicalIndividualScoringService::CANONICAL_RANKING_FROZEN_MESSAGE, $exception->getMessage());
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: int}>  $frozen
     */
    private function assertScoresAndRanksUnchanged(array $frozen): void
    {
        foreach ($frozen as $id => $expected) {
            $fresh = Application::query()->findOrFail($id);
            $this->assertSame($expected, [
                (string) $fresh->final_score_calc,
                (string) $fresh->final_score,
                (int) $fresh->ranking_position,
            ]);
        }
    }

    // J — immutability

    public function test_j_confirmed_outcome_ranking_and_status_are_immutable(): void
    {
        [, $members, $competition, [$a]] = $this->rankedCompetition([['scores' => [40, 40, 40]]]);
        $this->draft($competition, $members, $a, 'support', '2000');
        $this->assertTrue($this->confirm($competition, $members)->succeeded);

        $rankingId = CanonicalFinalRanking::query()->value('id');
        $this->assertSame(CanonicalOutcomeService::ALREADY_CONFIRMED_MESSAGE, $this->draft($competition, $members, $a, 'support', '1000')->error);
        $this->assertTrue($this->confirm($competition, $members)->succeeded);
        $this->assertSame($rankingId, CanonicalFinalRanking::query()->value('id'));

        foreach ([
            fn () => CanonicalOutcome::query()->firstOrFail()->update(['approved_amount' => '1.00']),
            fn () => CanonicalOutcome::query()->firstOrFail()->delete(),
            fn () => $a->fresh()->update(['status' => 'submitted']),
            fn () => $a->fresh()->update(['approved_amount' => '5.00']),
            fn () => $a->fresh()->update(['ranking_position' => 2]),
            fn () => $a->fresh()->forceFill(['final_score_calc' => '41.0000000000'])->save(),
            fn () => $a->fresh()->forceFill(['final_score' => '41.00'])->save(),
            fn () => CanonicalFinalRanking::query()->firstOrFail()->update(['total_approved' => '1.00']),
            fn () => CanonicalFinalRanking::query()->firstOrFail()->delete(),
        ] as $index => $mutation) {
            try {
                $mutation();
                $this->fail("Mutation {$index} should be blocked.");
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('approved', $a->fresh()->status);
        $this->assertSame('2000.00', (string) $a->fresh()->approved_amount);
    }

    public function test_j_tampered_score_or_rank_blocks_confirmation(): void
    {
        [, $members, $competition, [$a, $b]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45]],
            ['scores' => [40, 40, 40]],
        ]);
        $this->draft($competition, $members, $a, 'support', '2000');
        $this->draft($competition, $members, $b, 'support', '2000');

        DB::table('applications')->where('id', $b->id)->update(['ranking_position' => 1]);
        $this->assertSame(CanonicalOutcomeService::RANKING_CHANGED_MESSAGE, $this->confirm($competition, $members)->error);
        DB::table('applications')->where('id', $b->id)->update(['ranking_position' => 2, 'final_score_calc' => '41.0000000000']);
        $this->assertSame(CanonicalOutcomeService::RANKING_CHANGED_MESSAGE, $this->confirm($competition, $members)->error);
        DB::table('applications')->where('id', $b->id)->update(['final_score_calc' => '40.0000000000']);
        $this->assertTrue($this->confirm($competition, $members)->succeeded);
    }

    // K — status

    public function test_k_confirmation_sets_approved_and_rejected_atomically(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [45, 45, 45]],
            ['scores' => [40, 40, 40]],
            ['scores' => [29, 29, 29]],
        ]);
        $byRank = $this->byRank($apps);
        $this->draft($competition, $members, $byRank[1], 'support', '2000');
        $this->draft($competition, $members, $byRank[2], 'reject', null, CanonicalOutcome::REASON_COMMISSION_REJECTED, 'Neusklađen plan.');
        $this->draft($competition, $members, $byRank[3], 'reject', null, CanonicalOutcome::REASON_BELOW_30);

        $this->assertTrue($this->confirm($competition, $members)->succeeded);

        $this->assertSame(['approved', '2000.00', null], [$byRank[1]->fresh()->status, (string) $byRank[1]->fresh()->approved_amount, $byRank[1]->fresh()->rejection_reason]);
        $this->assertSame(['rejected', null, CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_COMMISSION_REJECTED]], [$byRank[2]->fresh()->status, $byRank[2]->fresh()->approved_amount, $byRank[2]->fresh()->rejection_reason]);
        $this->assertSame('rejected', $byRank[3]->fresh()->status);
        $this->assertSame(3, CanonicalOutcome::query()->whereNotNull('confirmed_at')->count());
    }

    // L — signatures

    public function test_l_three_of_three_signatures_finalize_and_invalid_signers_are_blocked(): void
    {
        [, $members, $competition, [$a]] = $this->rankedCompetition([['scores' => [40, 40, 40]]]);
        $service = app(CanonicalOutcomeService::class);

        $this->assertSame(CanonicalOutcomeService::NOT_CONFIRMED_MESSAGE, $service->sign($competition, $members[G::ROLE_PREDSJEDNIK]->user)->error);
        $this->draft($competition, $members, $a, 'support', '2000');
        $this->confirm($competition, $members);

        [$otherCommission, $otherMembers] = $this->canonicalCommission();
        $this->assertSame(G::NOT_MEMBER_MESSAGE, $service->sign($competition, $otherMembers[G::ROLE_PREDSJEDNIK]->user)->error);
        $this->assertSame(G::NOT_MEMBER_MESSAGE, $service->sign($competition, $this->komisijaUser('outsider'))->error);

        $this->assertTrue($service->sign($competition, $members[G::ROLE_PREDSJEDNIK]->user)->succeeded);
        $this->assertSame(CanonicalOutcomeService::DUPLICATE_SIGNATURE_MESSAGE, $service->sign($competition, $members[G::ROLE_PREDSJEDNIK]->user)->error);
        $this->assertFalse(CanonicalFinalRanking::query()->firstOrFail()->isFinal());
        $this->assertSame(CanonicalPredlogService::NOT_SIGNED_MESSAGE, app(CanonicalPredlogService::class)->readinessBlockReason($competition));

        $this->assertTrue($service->sign($competition, $members[G::ROLE_SEKRETAR]->user)->succeeded);
        $this->assertFalse(CanonicalFinalRanking::query()->firstOrFail()->isFinal());
        $this->assertSame(0, CanonicalPredlog::query()->count());

        $this->assertTrue($service->sign($competition, $members[G::ROLE_SPOLJASNJI]->user)->succeeded);
        $this->assertTrue(CanonicalFinalRanking::query()->firstOrFail()->isFinal());
        $this->assertSame(CanonicalOutcomeService::ALREADY_FINAL_MESSAGE, $service->sign($competition, $members[G::ROLE_SPOLJASNJI]->user)->error);

        $signatures = CanonicalFinalRankingSignature::query()->orderBy('canonical_seat_no')->get();
        $this->assertSame([1, 2, 3], $signatures->pluck('canonical_seat_no')->map(fn ($seat) => (int) $seat)->all());
        $this->assertSame(G::ROLES, $signatures->pluck('canonical_seat')->all());
        $this->assertSame($members[G::ROLE_SEKRETAR]->user_id, (int) $signatures[1]->user_id);
        $this->assertNotSame('', $signatures[0]->signer_name);
        $this->assertNotNull($signatures[2]->signed_at);

        $this->expectException(LogicException::class);
        $signatures[0]->update(['signer_name' => 'X']);
    }

    public function test_l_invalid_mandate_and_replaced_member_cannot_sign(): void
    {
        [$commission, $members, $competition, [$a]] = $this->rankedCompetition([['scores' => [40, 40, 40]]]);
        $this->draft($competition, $members, $a, 'support', '2000');
        $this->confirm($competition, $members);
        $service = app(CanonicalOutcomeService::class);

        $vacated = app(CanonicalCommissionMembershipService::class)->vacate($members[G::ROLE_SPOLJASNJI], 'resigned', now(), $this->canonicalActor());
        $this->assertTrue($vacated->succeeded, (string) $vacated->error);
        $this->assertSame(G::NOT_MEMBER_MESSAGE, $service->sign($competition, $members[G::ROLE_SPOLJASNJI]->user)->error);

        Carbon::setTestNow(Carbon::parse('2027-06-01 10:00:00', 'Europe/Belgrade'));
        $this->assertNotNull($service->sign($competition, $members[G::ROLE_PREDSJEDNIK]->user)->error);
        $this->assertSame(0, CanonicalFinalRankingSignature::query()->count());
    }

    // M — Predlog

    public function test_m_predlog_is_ready_only_after_confirmation_and_three_signatures_and_is_private_and_immutable(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'type' => T::AUTHENTIC_LOCAL, 'total' => '1000.00'],
            ['scores' => [40, 40, 40], 'type' => T::INNOVATIVE, 'total' => '3000.00'],
            ['scores' => [29, 29, 29]],
        ]);
        $byRank = $this->byRank($apps);
        $predlog = app(CanonicalPredlogService::class);

        $this->assertSame(CanonicalPredlogService::NOT_CONFIRMED_MESSAGE, $predlog->readinessBlockReason($competition));
        $this->draft($competition, $members, $byRank[1], 'support', '800', null, 'Obrazloženje podrške', 'Interna napomena komisije');
        $this->draft($competition, $members, $byRank[2], 'support', '1500');
        $this->draft($competition, $members, $byRank[3], 'reject', null, CanonicalOutcome::REASON_BELOW_30);
        $this->assertSame(CanonicalPredlogService::NOT_SIGNED_MESSAGE, $predlog->readinessBlockReason($competition));
        $this->confirm($competition, $members);
        $this->assertSame(CanonicalPredlogService::NOT_SIGNED_MESSAGE, $predlog->readinessBlockReason($competition));
        $this->signAll($competition, $members);

        $this->assertNull($predlog->readinessBlockReason($competition));
        $record = CanonicalPredlog::query()->firstOrFail();
        $payload = $record->payload;
        $this->assertSame(CanonicalPredlogService::SCHEMA, $payload['schema']);
        $this->assertFalse($payload['is_public']);
        $this->assertFalse($payload['is_odluka']);
        $this->assertFalse($payload['is_contract']);
        $this->assertFalse($payload['is_payment']);
        $this->assertSame('2300.00', $payload['final_ranking']['total_approved']);
        $this->assertSame('7700.00', $payload['final_ranking']['residual_unallocated']);
        $this->assertCount(3, $payload['rows']);
        $this->assertSame([1, 2, 3], array_column($payload['rows'], 'rank'));
        $this->assertSame(['800.00', '1500.00', null], array_column($payload['rows'], 'approved_amount'));
        $this->assertSame([T::AUTHENTIC_LOCAL, T::INNOVATIVE], array_slice(array_column($payload['rows'], 'subsidy_type'), 0, 2));
        $this->assertSame('1000.00', $payload['rows'][0]['total_investment']);
        $this->assertSame('45.0000000000', $payload['rows'][0]['final_score_calc']);
        $this->assertSame('45.00', $payload['rows'][0]['final_score_display']);
        $this->assertCount(3, $payload['signatures']);
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('Interna napomena komisije', $encoded);
        $this->assertStringNotContainsString('remarks', $encoded);
        $this->assertStringNotContainsString('jmb', strtolower($encoded));
        $this->assertSame($record->fingerprint, CanonicalPredlogService::fingerprint($payload));

        $this->assertSame($record->id, $predlog->prepare(CanonicalFinalRanking::query()->firstOrFail())->id);
        $this->assertSame(1, CanonicalPredlog::query()->count());

        $this->expectException(LogicException::class);
        $record->update(['fingerprint' => str_repeat('0', 64)]);
    }

    // HTTP — thin controller, Commission only, contracts stay closed

    public function test_http_outcome_screen_is_commission_only_and_amounts_cannot_be_manipulated(): void
    {
        [, $members, $competition, [$a]] = $this->rankedCompetition([['scores' => [40, 40, 40], 'type' => T::INNOVATIVE, 'total' => '1000.00']]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;

        $this->actingAs($chair)->get(route('evaluation.canonical-outcome.show', $competition))
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition));
        $this->actingAs($this->applicant())->get(route('evaluation.canonical-outcome.show', $competition))->assertForbidden();
        $this->actingAs($this->komisijaUser('outsider'))->get(route('evaluation.canonical-outcome.show', $competition))->assertForbidden();

        $this->actingAs($chair)->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $a]), ['decision' => 'support', 'amount' => '999999'])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasErrors(['canonical_outcome' => CanonicalAmountCapPolicy::AMOUNT_ABOVE_CAP_MESSAGE]);
        $this->assertSame(0, CanonicalOutcome::query()->count());

        $this->actingAs($chair)->post(route('evaluation.canonical-outcome.draft', [$competition, $a]), ['decision' => 'support', 'amount' => '500'])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasNoErrors();
        $this->actingAs($chair)->post(route('evaluation.canonical-outcome.confirm', $competition))->assertSessionHasNoErrors();
        $this->assertSame('approved', $a->fresh()->status);

        $admin = User::factory()->create(['role_id' => Role::where('name', 'admin')->firstOrFail()->id, 'activation_status' => 'active', 'email_verified_at' => now()]);
        $this->actingAs($admin)->get(route('contracts.generate', $a))->assertForbidden();
        $this->actingAs($admin)->post(route('contracts.store', $a))->assertForbidden();
    }

    public function test_http_non_canonical_competition_is_not_found(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $zensko = Competition::create([
            'title' => 'Žensko '.uniqid(), 'type' => CompetitionProfileResolver::TYPE_WOMEN, 'status' => 'published', 'year' => 2026,
            'budget' => 10000, 'deadline_days' => 20, 'commission_id' => $commission->id,
            'start_date' => '2026-08-01', 'end_date' => '2026-08-21', 'published_at' => '2026-08-01 09:00:00',
        ]);

        $this->actingAs($members[G::ROLE_PREDSJEDNIK]->user)->get(route('evaluation.canonical-outcome.show', $zensko))->assertNotFound();
    }

    public function test_recorded_support_is_not_counted_twice_when_the_same_amount_is_corrected(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition($this->sixDistinct());
        $byRank = $this->byRank($apps);
        foreach (range(1, 4) as $rank) {
            $this->assertTrue($this->draft($competition, $members, $byRank[$rank], 'support', '2000.00')->succeeded, "rank {$rank}");
        }

        $position = app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh());
        $this->assertSame('10000.00', $position['budget']);
        $this->assertSame('8000.00', $position['supported']);
        $this->assertSame('2000.00', $position['remaining']);
        $this->assertSame('4000.00', $position['available'][$byRank[1]->id]);
        $this->assertSame('2000.00', $position['available'][$byRank[5]->id]);

        $corrected = $this->draft($competition, $members, $byRank[1], 'support', '2000.00');
        $this->assertSame(CanonicalOutcomeService::DECISION_LOCKED_MESSAGE, $corrected->error);
        $this->assertSame('2000.00', (string) CanonicalOutcome::query()->where('application_id', $byRank[1]->id)->firstOrFail()->approved_amount);
        $positionAfter = app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh());
        $this->assertSame('8000.00', $positionAfter['supported']);
        $this->assertSame('2000.00', $positionAfter['remaining']);
        $this->assertSame(0, CanonicalFinalRanking::query()->count());
    }

    public function test_chair_sees_the_confirm_failure_and_the_duplicate_notice(): void
    {
        $owner = $this->applicant();
        [, $members, $competition, [$first, $second]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'owner' => $owner, 'pib' => '71234569', 'type' => T::AUTHENTIC_LOCAL, 'total' => '5000.00'],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234569', 'type' => T::INNOVATIVE, 'total' => '5000.00'],
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;

        $this->actingAs($chair)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('10.000,00 €', false)
            ->assertSee('5.000,00 €', false)
            ->assertSee('2.000,00 €', false)
            ->assertDontSee('data-mmsp-decision checked', false)
            ->assertDontSee(A::DUPLICATE_REASON_REQUIRED_MESSAGE);

        $this->actingAs($chair)->post(route('evaluation.canonical-outcome.draft', [$competition, $first]), [
            'decision' => 'support',
            'amount' => '1000',
            'justification' => 'Odobreno je manje od tražene subvencije.',
        ])->assertRedirect(route('evaluation.mmsp-ranking', $competition))->assertSessionHasNoErrors();

        $this->actingAs($chair)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee(A::DUPLICATE_PIB_AUTOMATIC_NOTE)
            ->assertDontSee('name="reason"', false)
            ->assertSee('1.000,00 €', false)
            ->assertSee('9.000,00 €', false);

        $this->actingAs($chair)->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $second]), [
                'decision' => 'support',
                'amount' => '1000',
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasErrors(['canonical_outcome' => A::DUPLICATE_SUPPORT_MESSAGE]);

        $this->assertSame(1, CanonicalOutcome::query()->where('competition_id', $competition->id)->count());
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $this->assertSame('submitted', $second->fresh()->status);
    }

    public function test_ranking_table_shows_the_saved_rejection_reason_without_a_justification(): void
    {
        $owner = $this->applicant();
        [, $members, $competition, [$first, $second]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'owner' => $owner, 'pib' => '71234570', 'type' => T::AUTHENTIC_LOCAL],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234570', 'type' => T::INNOVATIVE],
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $reason = CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT];

        $this->assertSame(A::REDUCED_AMOUNT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $first, 'support', '1000')->error);
        $this->assertTrue($this->draft($competition, $members, $first, 'support', '1000', null, 'Iznos je manji od traženog.')->succeeded);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $second, 'reject', null, CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT)->error);
        $rejected = $this->draft($competition, $members, $second, 'reject', null, null, 'Isti podnosilac je već podržan.');
        $this->assertTrue($rejected->succeeded, (string) $rejected->error);
        $this->assertSame(CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT, CanonicalOutcome::query()->where('application_id', $second->id)->value('rejection_reason'));

        $this->actingAs($chair)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee($reason)
            ->assertSee('Odbija')
            ->assertSee('class="mmsp-col-decision"', false)
            ->assertSee('data-testid="mmsp-ranking-recorded-conclusions"', false)
            ->assertSee('break-inside: avoid', false);
    }

    public function test_below_threshold_card_has_no_form_and_all_below_threshold_confirms_the_final_ranking(): void
    {
        [, $members, $competition, [$application]] = $this->rankedCompetition([['scores' => [20, 20, 20], 'total' => '5000.00']]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;

        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $outcome = CanonicalOutcome::query()->where('application_id', $application->id)->firstOrFail();
        $this->assertSame(CanonicalOutcome::REJECT, $outcome->decision);
        $this->assertSame(CanonicalOutcome::REASON_BELOW_30, $outcome->rejection_reason);
        $this->assertNull($outcome->approved_amount);
        $this->assertNull($outcome->justification);
        $this->assertNotNull($outcome->confirmed_at);
        $fresh = $application->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('20.0000000000', (string) $fresh->final_score_calc);
        $this->assertSame('20.00', (string) $fresh->final_score);
        $this->assertSame(1, (int) $fresh->ranking_position);

        $this->actingAs($chair)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('Ispod praga od 30 bodova')
            ->assertSee('20.00 / 50')
            ->assertSee($application->founder_name)
            ->assertSee('#1')
            ->assertDontSee('data-mmsp-decision-form', false)
            ->assertDontSee(route('evaluation.canonical-outcome.draft', [$competition, $application]), false);

        $before = $outcome->fresh()->getAttributes();
        $this->actingAs($chair)->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $application]), [
                'decision' => 'reject',
                'reason' => CanonicalOutcome::REASON_BELOW_30,
                'justification' => 'Ručni zaključak.',
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasErrors(['canonical_outcome' => CanonicalOutcomeService::ALREADY_CONFIRMED_MESSAGE]);
        $this->assertSame($before, $outcome->fresh()->getAttributes());
    }

    public function test_display_of_30_does_not_hide_a_full_precision_score_below_the_threshold(): void
    {
        $this->assertSame('30.00', \App\Support\CompetitionRanking::roundHalfUp('29.9950000000'));
        $this->assertTrue(A::belowThreshold('29.9950000000'));
        $this->assertFalse(A::belowThreshold('30.0000000000'));

        [, $members, $competition, [$exact]] = $this->rankedCompetition([['scores' => [30, 30, 30]]]);
        $this->assertSame('30.0000000000', (string) $exact->fresh()->final_score_calc);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $exact->id)->first());

        DB::table('applications')->where('id', $exact->id)->update([
            'final_score_calc' => '29.9950000000',
            'final_score' => '30.00',
        ]);

        $page = $this->actingAs($members[G::ROLE_PREDSJEDNIK]->user)
            ->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk();
        $html = $page->getContent();
        $line = strpos($html, 'Ispod praga od 30 bodova');
        $score = strpos($html, '30.00 / 50');
        $this->assertNotFalse($line);
        $this->assertNotFalse($score);
        $this->assertGreaterThan($line, $score);
        $page->assertDontSee('data-mmsp-decision-form', false);
    }

    public function test_previously_formed_preliminary_ranking_receives_only_the_missing_below_threshold_outcome(): void
    {
        [, $members, $competition, [$below, $exact]] = $this->rankedCompetition([
            ['scores' => [30, 30, 29]],
            ['scores' => [30, 30, 30]],
        ]);
        $formedAt = (string) $competition->fresh()->canonical_ranking_formed_at;
        $calc = (string) $below->fresh()->final_score_calc;
        $rank = (int) $below->fresh()->ranking_position;
        $existing = CanonicalOutcome::query()->where('application_id', $below->id)->firstOrFail();
        DB::table('canonical_outcomes')->where('id', $existing->id)->update(['justification' => 'Postojeći ishod']);
        $scoring = app(CanonicalIndividualScoringService::class);

        $this->assertTrue($scoring->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertSame(1, CanonicalOutcome::query()->where('application_id', $below->id)->count());
        $this->assertSame('Postojeći ishod', $existing->fresh()->justification);
        $this->assertSame($formedAt, (string) $competition->fresh()->canonical_ranking_formed_at);
        $this->assertSame($calc, (string) $below->fresh()->final_score_calc);
        $this->assertSame($rank, (int) $below->fresh()->ranking_position);

        DB::table('canonical_outcomes')->where('application_id', $below->id)->delete();
        DB::table('applications')->where('id', $below->id)->update([
            'status' => 'submitted',
            'rejection_reason' => null,
        ]);
        foreach (['closed', 'completed'] as $status) {
            $competition->forceFill(['status' => $status])->save();
            $this->assertTrue($scoring->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
            $this->assertNull(CanonicalOutcome::query()->where('application_id', $below->id)->first());
            $this->assertSame($formedAt, (string) $competition->fresh()->canonical_ranking_formed_at);
        }

        $competition->forceFill(['status' => 'published'])->save();
        $this->assertTrue($scoring->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertTrue($scoring->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertSame($formedAt, (string) $competition->fresh()->canonical_ranking_formed_at);
        $this->assertSame($calc, (string) $below->fresh()->final_score_calc);
        $this->assertSame($rank, (int) $below->fresh()->ranking_position);
        $this->assertSame('rejected', $below->fresh()->status);
        $this->assertSame(CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_BELOW_30], $below->fresh()->rejection_reason);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $exact->id)->first());
        $this->assertSame('submitted', $exact->fresh()->status);

        $outcome = CanonicalOutcome::query()->where('application_id', $below->id)->firstOrFail();
        $this->assertSame(1, CanonicalOutcome::query()->where('application_id', $below->id)->count());
        $this->assertSame(CanonicalOutcome::REJECT, $outcome->decision);
        $this->assertSame(CanonicalOutcome::REASON_BELOW_30, $outcome->rejection_reason);
        $this->assertNull($outcome->confirmed_at);
        $before = $outcome->getAttributes();

        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->actingAs($chair)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertDontSee(route('evaluation.canonical-outcome.draft', [$competition, $below]), false)
            ->assertSee(route('evaluation.canonical-outcome.draft', [$competition, $exact]), false);
        $this->actingAs($chair)->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $below]), [
                'decision' => 'reject',
                'reason' => CanonicalOutcome::REASON_BELOW_30,
                'justification' => 'Ručni zaključak.',
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasErrors(['canonical_outcome' => CanonicalOutcomeService::BELOW_THRESHOLD_AUTOMATIC_MESSAGE]);
        $this->assertSame($before, $outcome->fresh()->getAttributes());
        $this->assertSame(1, CanonicalOutcome::query()->where('application_id', $below->id)->count());

        $this->assertTrue($this->draft($competition, $members, $exact, 'support', '2000')->succeeded);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $this->assertNotNull($outcome->fresh()->confirmed_at);
        $this->assertSame('approved', $exact->fresh()->status);
        $this->assertSame($calc, (string) $below->fresh()->final_score_calc);
        $this->assertSame($rank, (int) $below->fresh()->ranking_position);
        $this->assertSame($formedAt, (string) $competition->fresh()->canonical_ranking_formed_at);
    }

    public function test_requested_subsidy_and_statutory_caps_are_checked_before_the_conclusion_is_saved(): void
    {
        [, $members, $competition, [$app]] = $this->rankedCompetition([
            ['scores' => [40, 40, 40], 'requested' => '1000.00'],
        ]);

        $this->assertSame(A::AMOUNT_EXCEEDS_REQUESTED_MESSAGE, $this->draft($competition, $members, $app, 'support', '1000.01')->error);
        $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_ABOVE_CAP_MESSAGE, $this->draft($competition, $members, $app, 'support', '2000.01')->error);
        $this->assertSame(0, CanonicalOutcome::query()->count());

        [, $members, $competition, [$innovative]] = $this->rankedCompetition([
            ['scores' => [40, 40, 40], 'type' => T::INNOVATIVE, 'total' => '1000.00'],
        ]);
        $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_ABOVE_CAP_MESSAGE, $this->draft($competition, $members, $innovative, 'support', '500.01')->error);
        $this->assertTrue($this->draft($competition, $members, $innovative, 'support', '500')->succeeded);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
    }

    public function test_remaining_budget_that_covers_the_requested_subsidy_is_not_insufficient_funds(): void
    {
        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [48, 48, 48]],
            ['scores' => [47, 47, 47]],
            ['scores' => [46, 46, 46]],
            ['scores' => [45, 45, 45]],
            ['scores' => [44, 44, 44]],
            ['scores' => [40, 40, 40], 'requested' => '500.00'],
        ]);
        $byRank = $this->byRank($apps);
        foreach (range(1, 4) as $rank) {
            $this->assertTrue($this->draft($competition, $members, $byRank[$rank], 'support', '2000')->succeeded, "rank {$rank}");
        }
        $this->assertTrue($this->draft($competition, $members, $byRank[5], 'support', '1200', null, 'Djelimična podrška ostavlja 800 eura.')->succeeded);

        $position = app(CanonicalOutcomeService::class)->fundingPosition($competition->fresh());
        $this->assertSame('800.00', $position['available'][$byRank[6]->id]);

        $rejected = $this->draft($competition, $members, $byRank[6], 'reject', null, CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, 'Komisija odbija iako tražena subvencija staje u preostali budžet.');
        $this->assertTrue($rejected->succeeded, (string) $rejected->error);
        $this->assertSame(
            CanonicalOutcome::REASON_COMMISSION_REJECTED,
            CanonicalOutcome::query()->where('application_id', $byRank[6]->id)->value('rejection_reason'),
        );
    }

    public function test_first_successful_save_locks_the_conclusion_against_a_later_http_change(): void
    {
        [, $members, $competition, [$first, $second]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45]],
            ['scores' => [40, 40, 40]],
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $justification = 'Djelimična podrška uz obrazloženje.';
        $remarks = 'Napomena predsjednika.';

        $this->actingAs($chair->user)
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $first]), [
                'decision' => 'support',
                'amount' => '1000',
                'justification' => $justification,
                'remarks' => $remarks,
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasNoErrors();

        $saved = CanonicalOutcome::query()->where('application_id', $first->id)->firstOrFail();
        $this->assertNotNull($saved->confirmed_at);
        $this->assertSame(CanonicalOutcome::SUPPORT, $saved->decision);
        $this->assertSame('1000.00', (string) $saved->approved_amount);
        $this->assertSame($justification, $saved->justification);
        $this->assertSame($remarks, $saved->remarks);
        $this->assertSame((int) $chair->id, (int) $saved->recorded_by_member_id);
        $lockedAt = $saved->confirmed_at->toIso8601String();

        $this->actingAs($chair->user)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee(CanonicalOutcomeService::DECISION_LOCKED_MESSAGE)
            ->assertSee(CanonicalOutcomeService::DECISION_LOCK_NOTICE)
            ->assertSee($justification)
            ->assertSee($remarks)
            ->assertSee($chair->name)
            ->assertSee($saved->confirmed_at->format('d.m.Y'))
            ->assertDontSee(route('evaluation.canonical-outcome.draft', [$competition, $first]), false)
            ->assertSee(route('evaluation.canonical-outcome.draft', [$competition, $second]), false);

        $this->actingAs($chair->user)
            ->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $first]), [
                'decision' => 'reject',
                'justification' => 'Pokušaj izmjene zaključanog zaključka.',
                'remarks' => 'Nova napomena.',
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasErrors(['canonical_outcome' => CanonicalOutcomeService::DECISION_LOCKED_MESSAGE]);

        $saved->refresh();
        $this->assertSame(CanonicalOutcome::SUPPORT, $saved->decision);
        $this->assertSame('1000.00', (string) $saved->approved_amount);
        $this->assertSame($justification, $saved->justification);
        $this->assertSame($remarks, $saved->remarks);
        $this->assertSame($lockedAt, $saved->confirmed_at->toIso8601String());
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
    }

    public function test_failed_save_does_not_lock_and_a_rejected_final_validation_rolls_back_the_last_write(): void
    {
        $owner = $this->applicant();
        [, $members, $competition, [$better, $worse]] = $this->rankedCompetition([
            ['scores' => [45, 45, 45], 'owner' => $owner, 'pib' => '71234582', 'type' => T::AUTHENTIC_LOCAL],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234582', 'type' => T::INNOVATIVE],
        ]);

        $this->assertSame(CanonicalAmountCapPolicy::AMOUNT_ABOVE_CAP_MESSAGE, $this->draft($competition, $members, $better, 'support', '2000.01')->error);
        $this->assertSame(A::REJECT_JUSTIFICATION_REQUIRED_MESSAGE, $this->draft($competition, $members, $better, 'reject', null)->error);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $better->id)->first());

        $justification = 'Komisija obrazlaže odbijanje bolje rangirane prijave.';
        $remarks = 'Napomena uz zaključano odbijanje.';
        $this->assertTrue($this->draft($competition, $members, $better, 'reject', null, null, $justification, $remarks)->succeeded);
        $locked = CanonicalOutcome::query()->where('application_id', $better->id)->firstOrFail();
        $this->assertNotNull($locked->confirmed_at);
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, $locked->rejection_reason);
        $lockedAt = $locked->confirmed_at->toIso8601String();

        $this->assertTrue($this->draft($competition, $members, $worse, 'support', '2000')->succeeded);
        $this->assertNotNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $locked->refresh();
        $this->assertSame(CanonicalOutcome::REASON_COMMISSION_REJECTED, $locked->rejection_reason);
        $this->assertSame($justification, $locked->justification);
        $this->assertSame($remarks, $locked->remarks);
        $this->assertSame($lockedAt, $locked->confirmed_at->toIso8601String());

        [, $members, $competition, $apps] = $this->rankedCompetition([
            ['scores' => [48, 48, 48]],
            ['scores' => [47, 47, 47]],
            ['scores' => [46, 46, 46]],
            ['scores' => [45, 45, 45]],
            ['scores' => [44, 44, 44]],
            ['scores' => [42, 42, 42], 'owner' => $owner, 'pib' => '71234583', 'type' => T::AUTHENTIC_LOCAL],
            ['scores' => [40, 40, 40], 'owner' => $owner, 'pib' => '71234583', 'type' => T::INNOVATIVE],
        ]);
        $byRank = $this->byRank($apps);
        foreach (range(1, 4) as $rank) {
            $this->assertTrue($this->draft($competition, $members, $byRank[$rank], 'support', '2000')->succeeded, "rank {$rank}");
        }
        $this->assertTrue($this->draft($competition, $members, $byRank[5], 'support', '1500', null, 'Djelimična podrška ostavlja 500 eura.')->succeeded);
        $this->assertTrue($this->draft($competition, $members, $byRank[6], 'reject', null, null, 'Preostala sredstva ne pokrivaju traženu subvenciju.')->succeeded);
        $rejected = CanonicalOutcome::query()->where('application_id', $byRank[6]->id)->firstOrFail();
        $this->assertSame(CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, $rejected->rejection_reason);
        $rejectedAt = $rejected->confirmed_at->toIso8601String();
        $preserved = CanonicalOutcome::query()->whereIn('application_id', [
            $byRank[1]->id, $byRank[2]->id, $byRank[3]->id, $byRank[4]->id, $byRank[5]->id, $byRank[6]->id,
        ])->orderBy('application_id')->get()->map(fn (CanonicalOutcome $outcome) => [
            (int) $outcome->application_id,
            $outcome->decision,
            $outcome->approved_amount === null ? null : (string) $outcome->approved_amount,
            $outcome->rejection_reason,
            $outcome->justification,
            $outcome->confirmed_at?->toIso8601String(),
        ])->all();

        $result = $this->draft($competition, $members, $byRank[7], 'support', '400', null, 'Podrška istog PIB-a poslije zaključanog odbijanja.');
        $this->assertStringStartsWith(A::DUPLICATE_REASON_REQUIRED_MESSAGE, (string) $result->error);
        $this->assertNull(CanonicalOutcome::query()->where('application_id', $byRank[7]->id)->first());
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());
        $rejected->refresh();
        $this->assertSame(CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, $rejected->rejection_reason);
        $this->assertSame($rejectedAt, $rejected->confirmed_at->toIso8601String());
        $this->assertSame($preserved, CanonicalOutcome::query()->whereIn('application_id', [
            $byRank[1]->id, $byRank[2]->id, $byRank[3]->id, $byRank[4]->id, $byRank[5]->id, $byRank[6]->id,
        ])->orderBy('application_id')->get()->map(fn (CanonicalOutcome $outcome) => [
            (int) $outcome->application_id,
            $outcome->decision,
            $outcome->approved_amount === null ? null : (string) $outcome->approved_amount,
            $outcome->rejection_reason,
            $outcome->justification,
            $outcome->confirmed_at?->toIso8601String(),
        ])->all());
    }

    // ── helpers ──────────────────────────────────────────────────────────

    /**
     * @param  list<array{scores: array{0: int, 1: int, 2: int}, type?: string, total?: string, stage?: string, owner?: User, pib?: string, frozen?: bool}>  $specs
     * @return array{0: Commission, 1: array<string, CommissionMember>, 2: Competition, 3: list<Application>}
     */
    private function rankedCompetition(array $specs, int $budget = 10000, bool $thirdSession = true, bool $formRanking = true, bool $interviewSession = true): array
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = Competition::create([
            'title' => 'Poziv MMSP '.uniqid(),
            'type' => self::CANONICAL,
            'status' => 'published',
            'year' => 2026,
            'budget' => $budget,
            'deadline_days' => 20,
            'commission_id' => $commission->id,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-21',
            'published_at' => '2026-08-01 09:00:00',
        ]);
        $this->confirmOrdinarySession($competition);

        $apps = [];
        foreach ($specs as $spec) {
            $app = $this->finalApplication($competition, $spec);
            $result = app(CompletenessAssessmentService::class)
                ->record($app, $members[G::ROLE_PREDSJEDNIK]->user, ApplicationCompletenessAssessment::COMPLETE);
            $this->assertTrue($result->succeeded, (string) $result->error);
            $apps[] = $app;
        }

        if ($interviewSession) {
            $this->confirmSession($competition, $members, G::PURPOSE_INTERVIEW);
        }

        if ($formRanking) {
            $scoring = app(CanonicalIndividualScoringService::class);
            foreach ($apps as $index => $app) {
                foreach ([G::ROLE_PREDSJEDNIK, G::ROLE_SEKRETAR, G::ROLE_SPOLJASNJI] as $seat => $role) {
                    $scoring->recordCanonicalFinalScore(Application::query()->findOrFail($app->id), $members[$role]->user, $this->criteriaSumming($specs[$index]['scores'][$seat]), null, true);
                }
            }
            $this->assertTrue($scoring->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        }

        if ($thirdSession) {
            $this->confirmSession($competition, $members, G::PURPOSE_FINAL_DECISION);
        }

        return [$commission, $members, $competition->fresh(), array_map(fn (Application $app) => $app->fresh(), $apps)];
    }

    /**
     * @param  array{type?: string, total?: string, requested?: string, stage?: string, owner?: User, pib?: string, frozen?: bool}  $spec
     */
    private function finalApplication(Competition $competition, array $spec): Application
    {
        $owner = $spec['owner'] ?? $this->applicant();
        $pib = $spec['pib'] ?? $this->nextPib();
        $type = $spec['type'] ?? T::AUTHENTIC_LOCAL;
        $total = $spec['total'] ?? '5000.00';
        $legalMaximum = app(CanonicalAmountCapPolicy::class)->legalMaximum((string) $competition->budget, $type, $total);
        $requested = $spec['requested'] ?? $legalMaximum ?? $total;

        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $owner->id,
            'applicant_type' => 'doo',
            'business_stage' => array_key_exists('stage', $spec) ? $spec['stage'] : 'razvoj',
            'status' => 'submitted',
            'business_plan_name' => 'Plan '.uniqid(),
            'founder_name' => 'Osnivač '.uniqid(),
            'doo_name' => 'Firma '.uniqid(),
            'pib' => $pib,
            'submitted_at' => now(),
            'redni_broj' => Application::query()->where('competition_id', $competition->id)->count() + 1,
        ]);

        FinalApplicationClaim::query()->create([
            'user_id' => $owner->id,
            'competition_id' => $competition->id,
            'application_id' => $application->id,
            'claimed_at' => now(),
            'subsidy_type' => $type,
            'beneficiary_pib' => $pib,
            'beneficiary_slot' => FinalApplicationClaim::query()->where('competition_id', $competition->id)->where('beneficiary_pib', $pib)->count() + 1,
        ]);

        (new CanonicalInvestmentPlan)->forceFill([
            'application_id' => $application->id,
            'subsidy_type' => $type,
            'total_investment' => $total,
            'own_contribution' => '0.00',
            'expected_subsidy' => $requested,
            'expense_lines' => [['cost_type' => 'oprema', 'description' => 'Oprema', 'amount' => $total]],
            'frozen_at' => ($spec['frozen'] ?? true) ? now() : null,
        ])->save();

        return $application->fresh();
    }

    private function applicant(): User
    {
        return User::factory()->create([
            'email' => 'podnosilac-'.uniqid().'@example.test',
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    private function nextPib(): string
    {
        return '8'.str_pad((string) ++$this->pibCounter, 7, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function confirmSession(Competition $competition, array $members, string $purpose): CommissionSession
    {
        $service = app(CanonicalCommissionSessionService::class);
        $result = $purpose === G::PURPOSE_FINAL_DECISION
            ? $this->recordThirdSession($competition, $members)
            : $service->record($competition, $members[G::ROLE_PREDSJEDNIK]->user, $purpose, now(), $this->fullAttendance($members));
        $this->assertTrue($result->succeeded, (string) $result->error);
        $session = CommissionSession::query()->findOrFail($result->recordId);
        $confirm = $service->confirm($session, $members[G::ROLE_PREDSJEDNIK]->user);
        $this->assertTrue($confirm->succeeded, (string) $confirm->error);

        return $session->fresh();
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function recordThirdSession(Competition $competition, array $members): ProcessWriteResult
    {
        return app(CanonicalCommissionSessionService::class)->record(
            $competition, $members[G::ROLE_PREDSJEDNIK]->user, G::PURPOSE_FINAL_DECISION, CarbonImmutable::now(), $this->fullAttendance($members),
        );
    }

    /**
     * @param  array<string, CommissionMember>  $members
     * @return array<int, string>
     */
    private function fullAttendance(array $members): array
    {
        return [
            $members[G::ROLE_PREDSJEDNIK]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SEKRETAR]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SPOLJASNJI]->id => G::ATTENDANCE_REMOTE,
        ];
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function draft(Competition $competition, array $members, Application $application, string $decision, mixed $amount, ?string $reason = null, ?string $justification = null, ?string $remarks = null): ProcessWriteResult
    {
        return app(CanonicalOutcomeService::class)->recordDraft($competition, $members[G::ROLE_PREDSJEDNIK]->user, $application->id, [
            'decision' => $decision,
            'amount' => $amount,
            'reason' => $reason,
            'justification' => $justification,
            'remarks' => $remarks,
        ]);
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function confirm(Competition $competition, array $members): ProcessWriteResult
    {
        return app(CanonicalOutcomeService::class)->confirm($competition, $members[G::ROLE_PREDSJEDNIK]->user);
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function signAll(Competition $competition, array $members): void
    {
        foreach ([G::ROLE_PREDSJEDNIK, G::ROLE_SEKRETAR, G::ROLE_SPOLJASNJI] as $role) {
            $result = app(CanonicalOutcomeService::class)->sign($competition, $members[$role]->user);
            $this->assertTrue($result->succeeded, (string) $result->error);
        }
    }

    /**
     * Six distinct ranks; created worst-first so the application id order is the reverse of the rank order.
     *
     * @return list<array{scores: array{0: int, 1: int, 2: int}}>
     */
    private function sixDistinct(): array
    {
        return array_map(fn (int $score) => ['scores' => [$score, $score, $score]], [40, 41, 42, 43, 44, 45]);
    }

    /**
     * Ranks 1–4 distinct, rank 5 shared by two applications with the given stages. Budget 10000, max 2000 each.
     *
     * @return list<array{scores: array{0: int, 1: int, 2: int}, stage?: ?string}>
     */
    private function boundaryTie(?string $firstStage, ?string $secondStage): array
    {
        return [
            ['scores' => [48, 48, 48]],
            ['scores' => [47, 47, 47]],
            ['scores' => [46, 46, 46]],
            ['scores' => [45, 45, 45]],
            ['scores' => [40, 40, 40], 'stage' => $firstStage],
            ['scores' => [40, 40, 40], 'stage' => $secondStage],
        ];
    }

    /**
     * @param  array<string, CommissionMember>  $members
     * @param  list<Application>  $apps
     */
    private function fundTopFour(Competition $competition, array $members, array $apps): void
    {
        foreach (array_slice($apps, 0, 4) as $app) {
            $result = $this->draft($competition, $members, $app, 'support', '2000');
            $this->assertTrue($result->succeeded, (string) $result->error);
        }
    }

    /**
     * @param  list<Application>  $apps
     * @return array<int, Application>
     */
    private function byRank(array $apps): array
    {
        $byRank = [];
        foreach ($apps as $app) {
            $byRank[(int) $app->fresh()->ranking_position] = $app->fresh();
        }

        return $byRank;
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
}
