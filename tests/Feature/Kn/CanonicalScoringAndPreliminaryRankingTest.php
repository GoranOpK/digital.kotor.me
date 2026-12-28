<?php

namespace Tests\Feature\Kn;

use App\Models\Application;
use App\Models\ApplicationComplaint;
use App\Models\ApplicationCompletenessAssessment;
use App\Models\CanonicalApplicantForm;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalOutcome;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\CommissionSession;
use App\Models\Competition;
use App\Models\EvaluationScore;
use App\Models\FinalApplicationClaim;
use App\Models\Role;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService as S;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance as G;
use App\Services\Competitions\Outcome\CanonicalOutcomeService;
use App\Services\Competitions\Commission\CanonicalCommissionMembershipService;
use App\Services\Competitions\Commission\CanonicalCommissionSessionService;
use App\Services\Competitions\CanonicalReviewState;
use App\Services\Competitions\ComplaintService;
use App\Services\Competitions\CompletenessAssessmentService;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CanonicalLegalForm;
use App\Support\CanonicalSubsidyType;
use App\Support\CompetitionProgramCatalog;
use App\Support\CompetitionRanking;
use App\Support\MmspP3Form;
use App\Support\ScoringProfileConfig;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Kn\Concerns\BuildsCanonicalCommission;
use Tests\TestCase;

/**
 * KN-SYNC-007 — canonical MMSP P3 scoring (3 seats, 10 criteria, no bonuses) and the
 * automatic, frozen preliminary ranking (full precision, shared ranks, no outcome).
 */
class CanonicalScoringAndPreliminaryRankingTest extends TestCase
{
    use BuildsCanonicalCommission;
    use RefreshDatabase;

    private const CANONICAL = CompetitionProfileResolver::TYPE_CANONICAL;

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

    // A — profile

    public function test_canonical_scoring_profile_is_active_with_three_seats_canonical_criteria_and_no_bonus(): void
    {
        $scoring = ScoringProfileConfig::for(self::CANONICAL);

        $this->assertTrue($scoring->scoringFormulaActive);
        $this->assertTrue(CompetitionProfileResolver::resolve(self::CANONICAL)->scoringRuntimeActive());
        $this->assertSame([1, 2, 3], $scoring->allowedSeats);
        $this->assertSame(3, $scoring->requiredFinalCount);
        $this->assertSame([], $scoring->bonusFlagKeys);
        $this->assertFalse($scoring->showsZavodBonus);
        $this->assertFalse($scoring->allowsIncompleteDraft);
        $this->assertTrue($scoring->hidesOtherScoresUntilLaterStep);
        $this->assertSame(range(1, 10), array_keys($scoring->criteria));
        $this->assertStringStartsWith('Kvalitet plana ulaganja', $scoring->criteria[1]);
        $this->assertStringStartsWith('Lokalna autentičnost', $scoring->criteria[5]);
        $this->assertStringStartsWith('Doprinos digitalizaciji', $scoring->criteria[7]);
        $this->assertStringStartsWith('Prezentacija plana na intervjuu', $scoring->criteria[10]);
        $this->assertSame(CompetitionProgramCatalog::STATUS_ACTIVE, CompetitionProgramCatalog::definitions()[self::CANONICAL]['status']);
    }

    public function test_women_youth_profiles_are_unchanged_and_ostalo_stays_fail_closed(): void
    {
        $canonical = ScoringProfileConfig::for(self::CANONICAL);

        $women = ScoringProfileConfig::for(CompetitionProfileResolver::TYPE_WOMEN);
        $this->assertSame([1, 2, 3, 4, 5], $women->allowedSeats);
        $this->assertSame(5, $women->requiredFinalCount);
        $this->assertSame(S::BONUS_FLAG_KEYS, $women->bonusFlagKeys);
        $this->assertTrue($women->showsZavodBonus);
        $this->assertTrue($women->scoringFormulaActive);
        $this->assertNotSame($canonical->criteria, $women->criteria);

        $youth = ScoringProfileConfig::for(CompetitionProfileResolver::TYPE_YOUTH);
        $this->assertSame([1, 2, 3], $youth->allowedSeats);
        $this->assertSame(3, $youth->requiredFinalCount);
        $this->assertSame(S::YOUTH_BONUS_FLAG_KEYS, $youth->bonusFlagKeys);
        $this->assertTrue($youth->allowsIncompleteDraft);
        $this->assertNotSame($canonical->criteria, $youth->criteria);

        foreach ([CompetitionProfileResolver::TYPE_OTHER, 'nepoznat'] as $type) {
            $policy = CompetitionProfileResolver::resolve($type);
            $this->assertTrue($policy->isFailClosed(), $type);
            $this->assertFalse($policy->scoringRuntimeActive(), $type);
        }

        [$commission, $members] = $this->canonicalCommission();
        $ostalo = $this->competition($commission, CompetitionProfileResolver::TYPE_OTHER);
        $application = $this->finalApplication($ostalo);
        $this->assertSame(G::NOT_CANONICAL_MESSAGE, $this->scoring()->canonicalCycleBlockReason($ostalo));
        $this->assertFalse($this->scoring()->persistCanonicalPreliminaryRankingIfReady($ostalo));
        $this->assertSame(G::NOT_CANONICAL_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($members[G::ROLE_PREDSJEDNIK]->user, $application));
        $this->assertForbiddenWith(G::NOT_CANONICAL_MESSAGE, fn () => $this->score($members[G::ROLE_PREDSJEDNIK], $application, 40));
        $this->assertSame(0, EvaluationScore::query()->count());
    }

    // B — write gates

    public function test_each_of_the_three_seats_records_exactly_one_final_score(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();

        foreach ($members as $member) {
            $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($member->user, $application->fresh()));
        }

        $this->score($members[G::ROLE_PREDSJEDNIK], $application, 50);
        $this->score($members[G::ROLE_SEKRETAR], $application, 41);
        $this->score($members[G::ROLE_SPOLJASNJI], $application, 10);

        $rows = EvaluationScore::query()->orderBy('canonical_seat_no')->get();
        $this->assertSame([1, 2, 3], $rows->pluck('canonical_seat_no')->map(fn ($seat) => (int) $seat)->all());
        $this->assertSame(
            [$members[G::ROLE_PREDSJEDNIK]->id, $members[G::ROLE_SEKRETAR]->id, $members[G::ROLE_SPOLJASNJI]->id],
            $rows->pluck('commission_member_id')->map(fn ($id) => (int) $id)->all()
        );
        $this->assertEquals([50, 41, 10], $rows->pluck('final_score')->map(fn ($v) => (int) $v)->all());
        $this->assertTrue($rows->every(fn (EvaluationScore $row) => $row->completed_at !== null));
    }

    public function test_http_store_records_a_confirmed_final_score_and_validates_input(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;

        $this->actingAs($chair)
            ->post(route('evaluation.store', $application), $this->criteriaSumming(40))
            ->assertSessionHasErrors('scoring_confirmed');
        $this->actingAs($chair)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), ['criterion_3' => 6, 'scoring_confirmed' => '1']))
            ->assertSessionHasErrors('criterion_3');
        $this->assertSame(0, EvaluationScore::query()->count());

        $this->actingAs($chair)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), ['scoring_confirmed' => '1', 'notes' => 'Obrazloženje.']))
            ->assertRedirect(route('evaluation.index', ['filter' => 'evaluated']))
            ->assertSessionHas('success', 'Ocjena je uspješno sačuvana.');

        $row = EvaluationScore::query()->sole();
        $this->assertSame(1, (int) $row->canonical_seat_no);
        $this->assertSame(40, (int) $row->final_score);
        $this->assertSame('Obrazloženje.', $row->notes);
    }

    public function test_p3_returns_to_the_evaluated_list_without_dropping_invalid_input(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $application->forceFill(['business_plan_name' => null])->save();
        CanonicalApplicantForm::query()->create([
            'application_id' => $application->id,
            'legal_form' => CanonicalLegalForm::PREDUZETNIK,
            'person_name' => 'Ana Anić',
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
        ])->forceFill(['frozen_at' => now()])->save();
        $application->finalClaim->update(['subsidy_type' => CanonicalSubsidyType::INNOVATIVE]);

        $open = $this->actingAs($chair)->get(route('evaluation.create', $application))->assertOk();
        $open->assertSee('id="mmsp-p3-print"', false)
            ->assertSee('Sačuvaj ocjene', false)
            ->assertDontSee('Planovi ulaganja koji ostvare manje od 30 bodova ne mogu biti podržani.')
            ->assertSee('max="5"', false);

        $this->actingAs($chair)
            ->followingRedirects()
            ->from(route('evaluation.create', $application))
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), [
                'criterion_3' => 6,
                'scoring_confirmed' => '1',
                'notes' => 'Napomena ostaje u obrascu',
            ]))
            ->assertOk()
            ->assertSee('Kriterijum 3 može biti najviše 5 poena.')
            ->assertSee('Napomena ostaje u obrascu')
            ->assertSee('value="6"', false)
            ->assertSee('id="mmsp-p3-print"', false);
        $this->assertSame(0, EvaluationScore::query()->count());

        $this->actingAs($chair)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), [
                'scoring_confirmed' => '1',
                'notes' => 'Sačuvana napomena',
            ]))
            ->assertRedirect(route('evaluation.index', ['filter' => 'evaluated']))
            ->assertSessionHas('success', 'Ocjena je uspješno sačuvana.');

        $this->actingAs($chair)
            ->get(route('evaluation.index', ['filter' => 'evaluated']))
            ->assertOk()
            ->assertSee('Ocjena je uspješno sačuvana.')
            ->assertSee('value="evaluated" selected', false)
            ->assertSee('Ana Anić')
            ->assertSee(CanonicalSubsidyType::label(CanonicalSubsidyType::INNOVATIVE))
            ->assertSee('Obrazac P3')
            ->assertDontSee('Naziv plana ulaganja');

        $locked = $this->actingAs($chair)->get(route('evaluation.create', $application->fresh()))->assertOk();
        $locked->assertSee('id="mmsp-p3-print"', false)
            ->assertSee('Individualna ocjena je zaključana i ne može se mijenjati.')
            ->assertSee('Sačuvana napomena')
            ->assertDontSee('name="criterion_1"', false);

        $this->actingAs($chair)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(30), [
                'scoring_confirmed' => '1',
            ]))
            ->assertForbidden();
        $this->assertSame(40, (int) EvaluationScore::query()->sole()->final_score);

        $application->forceFill(['status' => 'approved'])->save();
        $this->actingAs($chair)->get(route('evaluation.create', $application->fresh()))
            ->assertOk()
            ->assertSee('id="mmsp-p3-print"', false);

        $application->forceFill(['status' => 'rejected'])->save();
        $rejectedAfterScoring = $this->actingAs($chair)->get(route('evaluation.create', $application->fresh()))->assertOk();
        $rejectedAfterScoring->assertSee('id="mmsp-p3-print"', false)
            ->assertSee('Sačuvana napomena')
            ->assertDontSee('name="criterion_1"', false);

        $rejectedWithoutScore = $this->finalApplication($application->competition, [
            'business_plan_name' => null,
            'status' => 'rejected',
        ]);
        $this->actingAs($chair)->get(route('evaluation.create', $rejectedWithoutScore))
            ->assertOk()
            ->assertDontSee('id="mmsp-p3-print"', false);
    }

    public function test_commission_ranking_button_uses_the_mmsp_ranking_route(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $secretary = $members[G::ROLE_SEKRETAR]->user;
        $mmspRanking = route('evaluation.mmsp-ranking', $competition);
        $adminRanking = route('admin.competitions.ranking', $competition);

        $this->actingAs($chair)->get(route('admin.competitions.show', $competition))
            ->assertOk()
            ->assertDontSee('>Rang lista<', false)
            ->assertDontSee($mmspRanking, false)
            ->assertDontSee($adminRanking, false);

        $competition->forceFill(['status' => 'closed'])->save();
        $this->actingAs($chair)->get(route('admin.competitions.show', $competition))
            ->assertOk()
            ->assertSee('href="'.$mmspRanking.'"', false)
            ->assertSee('class="btn" style="background: #8b5cf6; color: #fff;">Rang lista</a>', false)
            ->assertDontSee('href="'.$adminRanking.'"', false);
        $this->actingAs($chair)->get($mmspRanking)
            ->assertOk()
            ->assertSee(S::CANONICAL_CYCLE_INCOMPLETE_MESSAGE)
            ->assertDontSee(S::CANONICAL_ADMIN_RANKING_ROUTE_MESSAGE);

        $this->scoreAll($members, $application, [40, 40, 40]);
        $this->actingAs($chair)->get($mmspRanking)->assertOk();
        $this->assertNotNull($competition->fresh()->canonical_ranking_formed_at);

        $this->actingAs($secretary)->get(route('admin.competitions.show', $competition))
            ->assertOk()
            ->assertSee('href="'.$mmspRanking.'"', false)
            ->assertDontSee('href="'.$adminRanking.'"', false);
        $this->actingAs($secretary)->get($mmspRanking)
            ->assertOk()
            ->assertSee('Preliminarna rang-lista');
        $this->actingAs($this->komisijaUser('van-rang-dugme'))
            ->get($mmspRanking)
            ->assertForbidden();

        $blade = file_get_contents(resource_path('views/admin/competitions/show.blade.php'));
        $this->assertStringContainsString("route('evaluation.youth-ranking', \$competition)", $blade);
        $this->assertStringContainsString("route('admin.competitions.ranking', \$competition)", $blade);
    }

    public function test_non_member_and_member_of_another_commission_are_blocked(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();
        [, $otherMembers] = $this->canonicalCommission();
        $outsider = $this->komisijaUser('van');
        $foreign = $otherMembers[G::ROLE_PREDSJEDNIK]->user;

        $this->assertSame(G::NOT_MEMBER_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($outsider, $application));
        $this->assertSame(G::NOT_MEMBER_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($foreign, $application));
        $this->assertForbiddenWith(G::NOT_MEMBER_MESSAGE, fn () => $this->scoring()->recordCanonicalFinalScore($application, $foreign, $this->criteriaSumming(50), null, true));

        $this->actingAs($foreign)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(50), ['scoring_confirmed' => '1']))
            ->assertForbidden();
        $this->actingAs($outsider)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(50), ['scoring_confirmed' => '1']))
            ->assertForbidden();
        $this->assertSame(0, EvaluationScore::query()->count());
    }

    public function test_undeclared_replaced_or_expired_governance_is_blocked(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();

        $members[G::ROLE_SEKRETAR]->update(['declarations_signed_at' => null]);
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($members[G::ROLE_SEKRETAR]->user, $application));
        $this->signDeclarations($members[G::ROLE_SEKRETAR]);

        $service = app(CanonicalCommissionMembershipService::class);
        $old = $members[G::ROLE_SPOLJASNJI];
        $this->assertTrue($service->vacate($old, 'resigned', now(), $this->canonicalActor())->succeeded);
        $this->assertSame(G::NOT_MEMBER_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($old->user, $application));
        $this->assertSame(G::COMMISSION_INCOMPLETE_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($members[G::ROLE_PREDSJEDNIK]->user, $application));
        $replacement = CommissionMember::query()->findOrFail(
            $service->replace($old, $this->komisijaUser('zamjena'), 'R-Z', now(), $this->canonicalActor())->recordId
        );
        $this->signDeclarations($replacement);
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($replacement->user, $application));

        Carbon::setTestNow(Carbon::parse('2027-01-02 10:00:00', 'Europe/Belgrade'));
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($members[G::ROLE_PREDSJEDNIK]->user, $application));
        $this->assertSame(0, EvaluationScore::query()->count());
    }

    public function test_incomplete_or_unreviewed_application_is_blocked(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $complete = $this->finalApplication($competition);
        $incomplete = $this->finalApplication($competition);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $completeness = app(CompletenessAssessmentService::class);

        $this->assertTrue($completeness
            ->record($complete, $chair, ApplicationCompletenessAssessment::COMPLETE)->succeeded);
        $this->assertSame(0, CommissionSession::query()->where('competition_id', $competition->id)->count());
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($chair, $complete->fresh()));
        $this->assertSame(G::SCORING_STAGE_CLOSED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair, $incomplete));

        $this->assertTrue($completeness
            ->record($incomplete, $chair, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        $this->assertNotNull(
            CommissionSession::query()
                ->where('competition_id', $competition->id)
                ->where('canonical_purpose', G::PURPOSE_ORDINARY)
                ->value('held_at')
        );
        CommissionSession::query()->where('competition_id', $competition->id)->delete();
        $this->assertSame(0, CommissionSession::query()->where('competition_id', $competition->id)->count());
        $this->assertTrue(app(G::class)->administrativeReviewReleased($competition->fresh()));
        $this->assertSame(S::CANONICAL_REVIEW_UNRESOLVED_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));
        $this->assertFalse($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($chair, $complete->fresh()));
        $this->score($members[G::ROLE_PREDSJEDNIK], $complete, 40);

        Carbon::setTestNow(Carbon::parse('2026-09-14 10:00:01', 'Europe/Belgrade'));
        $this->assertSame(CanonicalReviewState::INCOMPLETE, CanonicalReviewState::resolve($incomplete->fresh()));
        $this->assertSame(G::SEAT_SCORE_COMPLETED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair, $complete->fresh()));
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($members[G::ROLE_SEKRETAR]->user, $complete->fresh()));
        $this->assertSame(G::SCORING_STAGE_CLOSED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair, $incomplete->fresh()));
        $this->assertSame(S::CANONICAL_CYCLE_INCOMPLETE_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));
        $this->assertFalse($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertForbiddenWith(G::SCORING_STAGE_CLOSED_MESSAGE, fn () => $this->score($members[G::ROLE_PREDSJEDNIK], $incomplete, 40));
        $this->actingAs($chair)
            ->post(route('evaluation.store', $incomplete), array_merge($this->criteriaSumming(40), ['scoring_confirmed' => '1']))
            ->assertForbidden();
        $this->assertSame(1, EvaluationScore::query()->count());
        $this->assertSame($complete->id, (int) EvaluationScore::query()->sole()->application_id);
    }

    public function test_unresolved_complaint_blocks_scoring_until_decided(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->confirmOrdinarySession($competition);
        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($application, $chair, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        $this->confirmedSession($competition, $members);

        Carbon::setTestNow(Carbon::parse('2026-09-11 10:00:00', 'Europe/Belgrade'));
        $this->actingAs($application->user)
            ->post(route('applications.complaint', $application), ['body' => 'Prigovor.'])
            ->assertSessionHas('success');
        $complaint = ApplicationComplaint::query()->sole();

        $this->assertSame(CanonicalReviewState::COMPLAINT_PENDING, CanonicalReviewState::resolve($application->fresh()));
        $pendingList = $this->actingAs($chair)->get(route('evaluation.index'))->assertOk();
        $pendingRow = $this->rowContaining($pendingList->getContent(), CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL));
        $this->assertStringContainsString('Obrazac P3', $pendingRow);
        $this->assertStringNotContainsString('Ocjeni', $pendingRow);
        $this->assertSame(G::SCORING_STAGE_CLOSED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair, $application->fresh()));
        $this->assertSame(S::CANONICAL_REVIEW_UNRESOLVED_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));

        $this->assertTrue(app(ComplaintService::class)->decide($complaint, $chair, ApplicationComplaint::ACCEPTED, 'Prilog je bio dostavljen.')->succeeded);
        $this->assertSame(CanonicalReviewState::COMPLAINT_RESOLVED, CanonicalReviewState::resolve($application->fresh()));
        CommissionSession::query()->where('competition_id', $competition->id)->delete();
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($chair, $application->fresh()));

        $this->scoreAll($members, $application, [40, 40, 40]);
        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertSame(1, (int) $application->fresh()->ranking_position);
    }

    public function test_rejected_complaint_leaves_the_active_list_before_the_decision_deadline(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition, ['business_plan_name' => null]);
        $kept = $this->finalApplication($competition, [
            'business_plan_name' => null,
            'claim_subsidy_type' => CanonicalSubsidyType::INNOVATIVE,
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->confirmOrdinarySession($competition);
        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($application, $chair, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        $this->complete($kept, $members);
        $this->confirmedSession($competition, $members);

        Carbon::setTestNow(Carbon::parse('2026-09-11 10:00:00', 'Europe/Belgrade'));
        $this->actingAs($application->user)
            ->post(route('applications.complaint', $application), ['body' => 'Prigovor.'])
            ->assertSessionHas('success');
        $complaint = ApplicationComplaint::query()->where('application_id', $application->id)->sole();
        $this->assertTrue($complaint->decision_due_at->greaterThan(now()));

        $this->assertTrue(app(ComplaintService::class)->decide($complaint, $chair, ApplicationComplaint::REJECTED, 'Prilog nije dostavljen.')->succeeded);
        CommissionSession::query()->where('competition_id', $competition->id)->delete();

        $fresh = $application->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertNotNull($fresh->finalClaim);
        $this->assertSame(G::SCORING_STAGE_CLOSED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair, $fresh));
        $this->assertTrue($complaint->fresh()->decision_due_at->greaterThan(now()));

        foreach ($members as $member) {
            $user = $member->user;
            $eliminatedLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL);
            $keptLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::INNOVATIVE);
            $this->actingAs($user)->get(route('evaluation.index'))
                ->assertOk()
                ->assertDontSee($eliminatedLabel)
                ->assertSee($keptLabel);
            $this->actingAs($user)->get(route('evaluation.index', ['filter' => 'pending']))
                ->assertOk()
                ->assertDontSee($eliminatedLabel)
                ->assertSee($keptLabel);
            $this->actingAs($user)->get(route('evaluation.index', ['filter' => 'evaluated']))
                ->assertOk()
                ->assertDontSee($eliminatedLabel);
            $rejectedList = $this->actingAs($user)->get(route('evaluation.index', ['filter' => 'rejected']))
                ->assertOk()
                ->assertSee($eliminatedLabel)
                ->assertSee('Pregledaj')
                ->assertSee(ComplaintService::STATUS_LABELS[ComplaintService::STATUS_COMPLAINT_REJECTED])
                ->assertDontSee('U ocjenjivanju')
                ->assertDontSee($keptLabel);
            $this->assertStringNotContainsString('U ocjenjivanju', $this->rowContaining($rejectedList->getContent(), $eliminatedLabel));
            $this->actingAs($user)->get(route('evaluation.create', $application))->assertOk();
            $this->actingAs($user)
                ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), ['scoring_confirmed' => '1']))
                ->assertForbidden();
        }

        $this->assertSame(0, EvaluationScore::query()->where('application_id', $application->id)->count());
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($chair, $kept->fresh()));
    }

    public function test_expired_complaint_window_without_a_complaint_eliminates_only_after_the_notice(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition, ['business_plan_name' => 'Plan bez prigovora']);
        $kept = $this->finalApplication($competition, [
            'business_plan_name' => 'Plan koji ostaje u bodovanju',
            'claim_subsidy_type' => CanonicalSubsidyType::INNOVATIVE,
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->confirmOrdinarySession($competition);
        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($application, $chair, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        $this->complete($kept, $members);

        $assessment = ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->sole();
        $this->assertNotNull($assessment->notice_sent_at);
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertSame(CanonicalReviewState::COMPLAINT_ELIGIBLE, CanonicalReviewState::resolve($application->fresh()));

        $openLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL);
        $keptLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::INNOVATIVE);
        $openList = $this->actingAs($chair)->get(route('evaluation.index'))->assertOk();
        $openList->assertSee($openLabel)->assertSee($keptLabel);
        $openRow = $this->rowContaining($openList->getContent(), $openLabel);
        $this->assertStringContainsString(CanonicalReviewState::LABELS[CanonicalReviewState::COMPLAINT_ELIGIBLE], $openRow);
        $this->assertStringContainsString('Obrazac P3', $openRow);
        $this->assertStringNotContainsString('Ocjeni', $openRow);
        $this->assertStringNotContainsString('U ocjenjivanju', $openRow);
        $keptRow = $this->rowContaining($openList->getContent(), $keptLabel);
        $this->assertStringContainsString('U ocjenjivanju', $keptRow);
        $this->assertStringContainsString('Obrazac P3', $keptRow);
        $this->assertStringNotContainsString('Ocjeni', $keptRow);
        $this->assertStringNotContainsString('Pregledaj ocjenu', $keptRow);
        $this->actingAs($chair)->get(route('evaluation.index', ['filter' => 'rejected']))
            ->assertOk()
            ->assertDontSee($openLabel);

        Carbon::setTestNow(Carbon::parse('2026-09-13 10:00:00', 'Europe/Belgrade'));
        $this->actingAs($chair)->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee($openLabel);

        Carbon::setTestNow(Carbon::parse('2026-09-13 10:00:01', 'Europe/Belgrade'));
        $fresh = $application->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertSame(CanonicalReviewState::INCOMPLETE, CanonicalReviewState::resolve($fresh));
        $this->assertTrue(CanonicalReviewState::isFinallyEliminated($fresh));
        $this->assertSame(G::SCORING_STAGE_CLOSED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair, $fresh));

        foreach ($members as $member) {
            $user = $member->user;
            $this->actingAs($user)->get(route('evaluation.index'))
                ->assertOk()
                ->assertDontSee($openLabel)
                ->assertSee($keptLabel);
            $this->actingAs($user)->get(route('evaluation.index', ['filter' => 'pending']))
                ->assertOk()
                ->assertDontSee($openLabel);
            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertViewHas('applications', fn ($applications) => $applications->contains('id', $kept->id)
                    && ! $applications->contains('id', $application->id))
                ->assertDontSee($openLabel)
                ->assertSee($keptLabel)
                ->assertDontSee('href="'.route('evaluation.create', $application).'"', false)
                ->assertSee('href="'.route('evaluation.create', $kept).'"', false);
            $rejectedList = $this->actingAs($user)->get(route('evaluation.index', ['filter' => 'rejected']))
                ->assertOk()
                ->assertSee($openLabel)
                ->assertSee('Pregledaj')
                ->assertSee(CanonicalReviewState::LABELS[CanonicalReviewState::INCOMPLETE])
                ->assertDontSee('U ocjenjivanju')
                ->assertDontSee($keptLabel);
            $this->assertStringNotContainsString('U ocjenjivanju', $this->rowContaining($rejectedList->getContent(), $openLabel));
            $this->actingAs($user)->get(route('evaluation.create', $application))->assertOk();
            $this->actingAs($user)
                ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), ['scoring_confirmed' => '1']))
                ->assertForbidden();
        }
    }

    public function test_unsent_notice_does_not_start_the_complaint_window_or_eliminate(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition, ['business_plan_name' => null]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->confirmOrdinarySession($competition);
        $fake = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP unavailable'));

        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($application, $chair, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        Mail::swap($fake);

        $assessment = ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->sole();
        $this->assertNull($assessment->notice_sent_at);
        $this->assertSame('submitted', $application->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-09-20 10:00:00', 'Europe/Belgrade'));
        $this->assertFalse(CanonicalReviewState::isFinallyEliminated($application->fresh()));

        $waitingLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL);
        $list = $this->actingAs($chair)->get(route('evaluation.index'))->assertOk()->assertSee($waitingLabel);
        $row = $this->rowContaining($list->getContent(), $waitingLabel);
        $this->assertStringContainsString(ComplaintService::STATUS_LABELS[ComplaintService::STATUS_NOTICE_PENDING], $row);
        $this->assertStringContainsString('Obrazac P3', $row);
        $this->assertStringNotContainsString('Ocjeni', $row);
        $this->assertStringNotContainsString('U ocjenjivanju', $row);
        $this->assertStringNotContainsString(CanonicalReviewState::LABELS[CanonicalReviewState::INCOMPLETE], $row);
        $this->actingAs($chair)->get(route('evaluation.index', ['filter' => 'rejected']))
            ->assertOk()
            ->assertDontSee($waitingLabel);
        $this->actingAs($chair)->get(route('evaluation.index', ['filter' => 'pending']))
            ->assertOk()
            ->assertSee($waitingLabel);
    }

    public function test_previously_recorded_rejection_stays_submitted_and_is_only_in_the_rejected_filter(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition, ['business_plan_name' => null]);
        $kept = $this->finalApplication($competition, [
            'business_plan_name' => null,
            'claim_subsidy_type' => CanonicalSubsidyType::INNOVATIVE,
        ]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->confirmOrdinarySession($competition);
        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($application, $chair, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        $this->complete($kept, $members);
        $assessment = ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->sole();

        ApplicationComplaint::query()->create([
            'application_id' => $application->id,
            'competition_id' => $competition->id,
            'completeness_assessment_id' => $assessment->id,
            'submitted_by_user_id' => $application->user_id,
            'body' => 'Ranije evidentiran prigovor.',
            'submitted_at' => now(),
            'decision_due_at' => now()->addDays(7),
            'decision' => ApplicationComplaint::REJECTED,
            'decided_at' => now(),
            'decided_by_user_id' => $chair->id,
            'decision_notes' => 'Odbijeno ranije.',
            'decision_late' => false,
        ]);

        $fresh = $application->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertTrue(CanonicalReviewState::isFinallyEliminated($fresh));
        $this->assertTrue(ApplicationComplaint::query()->where('application_id', $application->id)->sole()->decision_due_at->greaterThan(now()));

        $rejectedLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL);
        $keptLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::INNOVATIVE);
        $this->actingAs($chair)->get(route('evaluation.index'))
            ->assertOk()
            ->assertDontSee($rejectedLabel)
            ->assertSee($keptLabel);
        $rejectedList = $this->actingAs($chair)->get(route('evaluation.index', ['filter' => 'rejected']))
            ->assertOk()
            ->assertSee($rejectedLabel)
            ->assertSee('Pregledaj')
            ->assertDontSee('U ocjenjivanju');
        $this->assertStringNotContainsString('U ocjenjivanju', $this->rowContaining($rejectedList->getContent(), $rejectedLabel));
    }

    public function test_pending_review_shows_its_status_instead_of_scoring(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition, ['business_plan_name' => null]);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->confirmOrdinarySession($competition);

        $reviewLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL);
        $list = $this->actingAs($chair)->get(route('evaluation.index'))->assertOk()->assertSee($reviewLabel);
        $row = $this->rowContaining($list->getContent(), $reviewLabel);
        $this->assertStringContainsString(CanonicalReviewState::LABELS[CanonicalReviewState::PENDING_REVIEW], $row);
        $this->assertStringContainsString('Obrazac P3', $row);
        $this->assertStringNotContainsString('Ocjeni', $row);
        $this->assertStringNotContainsString('U ocjenjivanju', $row);
        $this->actingAs($chair)->get(route('evaluation.index', ['filter' => 'rejected']))
            ->assertOk()
            ->assertDontSee($reviewLabel);
    }

    public function test_mmsp_list_shows_a_fifty_point_maximum(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();
        $this->scoreAll($members, $application, [40, 40, 40]);

        $fresh = $application->fresh();
        $this->assertFalse($this->scoring()->applicationHasFiveCanonicalSeats($fresh));
        $this->assertTrue($this->scoring()->applicationHasCanonicalCommissionSeats($fresh));

        $list = $this->actingAs($members[G::ROLE_PREDSJEDNIK]->user)->get(route('evaluation.index'))->assertOk();
        $list->assertSee('40.00 / 50');
        $list->assertDontSee(' / 58');
        $row = $this->rowContaining($list->getContent(), CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL));
        $this->assertStringNotContainsString(' / 58', $row);
        $this->assertStringContainsString('Ocijenjena prijava', $row);
        $this->assertStringNotContainsString('Vaša ocjena je unesena', $row);
    }

    public function test_missing_interview_session_blocks_scoring(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition);
        $this->complete($application, $members);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;

        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($chair, $application));
        $this->score($members[G::ROLE_PREDSJEDNIK], $application, 40);

        $unconfirmed = app(CanonicalCommissionSessionService::class)->record($competition, $chair, G::PURPOSE_INTERVIEW, now(), [
            $members[G::ROLE_PREDSJEDNIK]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SEKRETAR]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SPOLJASNJI]->id => G::ATTENDANCE_REMOTE,
        ]);
        $this->assertTrue($unconfirmed->succeeded, (string) $unconfirmed->error);
        $this->assertSame(1, EvaluationScore::query()->count());
    }

    public function test_scoring_is_rejected_before_the_commission_phase_and_opens_after_the_full_canonical_flow(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = Competition::create([
            'title' => 'Poziv C3 '.uniqid(),
            'type' => self::CANONICAL,
            'status' => 'published',
            'year' => 2026,
            'budget' => 10000,
            'deadline_days' => 20,
            'commission_id' => $commission->id,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-21',
            'published_at' => '2026-09-01 09:00:00',
        ]);
        $application = $this->finalApplication($competition);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $completeness = app(CompletenessAssessmentService::class);
        $assertScoringBlocked = function (string $message) use ($members, $application, $chair): void {
            foreach ($members as $member) {
                $this->assertSame($message, $this->scoring()->canonicalScoreWriteBlockReason($member->user, $application->fresh()));
            }
            $this->assertForbiddenWith($message, fn () => $this->score($members[G::ROLE_PREDSJEDNIK], $application, 40));
            $this->actingAs($chair)
                ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(40), ['scoring_confirmed' => '1']))
                ->assertForbidden();
            $this->assertSame(0, EvaluationScore::query()->count());
        };

        // Application deadline still open (2026-09-21 end of day).
        $this->assertFalse($competition->fresh()->isApplicationDeadlinePassed());
        $assertScoringBlocked(G::APPLICATION_DEADLINE_OPEN_MESSAGE);
        $this->assertSame(G::APPLICATION_DEADLINE_OPEN_MESSAGE, $completeness->record($application, $chair, ApplicationCompletenessAssessment::COMPLETE)->error);

        // Deadline passed. Scoring stays closed until this application is reviewed.
        // An electronic session or quorum record is not a prerequisite.
        Carbon::setTestNow(Carbon::parse('2026-09-22 10:00:00', 'Europe/Belgrade'));
        $this->assertTrue($competition->fresh()->isApplicationDeadlinePassed());
        $this->assertSame(0, CommissionSession::query()->where('competition_id', $competition->id)->count());
        $assertScoringBlocked(G::SCORING_STAGE_CLOSED_MESSAGE);
        $this->assertTrue($completeness->record($application, $chair, ApplicationCompletenessAssessment::COMPLETE)->succeeded);
        $this->assertNotNull(
            CommissionSession::query()
                ->where('competition_id', $competition->id)
                ->where('canonical_purpose', G::PURPOSE_ORDINARY)
                ->value('held_at')
        );
        CommissionSession::query()->where('competition_id', $competition->id)->delete();

        foreach ($members as $member) {
            $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($member->user, $application->fresh()));
        }
        $this->scoreAll($members, $application, [40, 41, 42]);
        $this->assertSame(3, EvaluationScore::query()->where('application_id', $application->id)->whereNotNull('completed_at')->count());
        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertSame(1, (int) $application->fresh()->ranking_position);
    }

    public function test_duplicate_is_blocked_and_completed_score_is_immutable(): void
    {
        [, $members, , [$application, $second]] = $this->readyCompetition(2);
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $this->score($chair, $application, 44, 'Prva ocjena.');
        $before = EvaluationScore::query()->sole()->getAttributes();

        $this->assertSame(G::SEAT_SCORE_COMPLETED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair->user, $application->fresh()));
        $this->assertForbiddenWith(G::SEAT_SCORE_COMPLETED_MESSAGE, fn () => $this->score($chair, $application, 10, 'Prepis.'));
        $this->actingAs($chair->user)
            ->post(route('evaluation.store', $application), array_merge($this->criteriaSumming(10), ['scoring_confirmed' => '1', 'notes' => 'Prepis.']))
            ->assertForbidden();

        $this->assertSame(1, EvaluationScore::query()->count());
        $this->assertSame($before, EvaluationScore::query()->sole()->getAttributes());
        $this->assertNull($this->scoring()->canonicalScoreWriteBlockReason($chair->user, $second));
    }

    public function test_replaced_member_score_survives_and_substitute_cannot_overwrite_the_seat(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $old = $members[G::ROLE_SEKRETAR];
        $this->score($old, $application, 45, 'Ocjena prije zamjene.');

        $service = app(CanonicalCommissionMembershipService::class);
        $service->vacate($old, 'resigned', now(), $this->canonicalActor());
        $replacement = CommissionMember::query()->findOrFail(
            $service->replace($old, $this->komisijaUser('zamjena'), 'R-Z', now(), $this->canonicalActor())->recordId
        );
        $this->signDeclarations($replacement);

        $this->assertSame(G::SEAT_SCORE_COMPLETED_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($replacement->user, $application->fresh()));
        $this->assertNotNull($this->scoring()->canonicalCompletedSeats($application->fresh()));

        $this->score($members[G::ROLE_PREDSJEDNIK], $application, 45);
        $this->score($members[G::ROLE_SPOLJASNJI], $application, 45);

        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));
        $seatTwo = EvaluationScore::query()->where('canonical_seat_no', 2)->sole();
        $this->assertSame($old->id, (int) $seatTwo->commission_member_id);
        $this->assertSame('Ocjena prije zamjene.', $seatTwo->notes);
    }

    public function test_partial_or_historical_bad_rows_fail_closed(): void
    {
        [, $members, $competition, [$partial, $badValue, $wrongSeat]] = $this->readyCompetition(3);
        $chair = $members[G::ROLE_PREDSJEDNIK];

        EvaluationScore::query()->create(array_merge($this->criteriaSumming(40), [
            'application_id' => $partial->id,
            'commission_member_id' => $members[G::ROLE_SEKRETAR]->id,
            'canonical_seat_no' => 2,
            'completed_at' => null,
        ]));
        EvaluationScore::query()->create(array_merge($this->criteriaSumming(40), [
            'application_id' => $badValue->id,
            'commission_member_id' => $members[G::ROLE_SEKRETAR]->id,
            'canonical_seat_no' => 2,
            'criterion_4' => 9,
            'completed_at' => now(),
        ]));
        EvaluationScore::query()->create(array_merge($this->criteriaSumming(40), [
            'application_id' => $wrongSeat->id,
            'commission_member_id' => $members[G::ROLE_SPOLJASNJI]->id,
            'canonical_seat_no' => 2,
            'completed_at' => now(),
        ]));
        $before = EvaluationScore::query()->orderBy('id')->get()->map->getAttributes()->all();

        foreach ([$partial, $badValue, $wrongSeat] as $application) {
            $this->assertNull($this->scoring()->canonicalCompletedSeats($application->fresh()));
            $this->assertNull($this->scoring()->aggregateCanonicalApplication($application->fresh()));
            $this->assertSame(S::CANONICAL_CORRUPT_ROW_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair->user, $application->fresh()));
            $this->assertForbiddenWith(S::CANONICAL_CORRUPT_ROW_MESSAGE, fn () => $this->score($chair, $application, 40));
        }

        $this->actingAs($members[G::ROLE_SEKRETAR]->user)
            ->post(route('evaluation.store', $partial), array_merge($this->criteriaSumming(50), ['scoring_confirmed' => '1']))
            ->assertForbidden();

        $this->assertSame(S::CANONICAL_CORRUPT_ROW_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));
        $this->assertFalse($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertNull($competition->fresh()->canonical_ranking_formed_at);
        $this->assertSame($before, EvaluationScore::query()->orderBy('id')->get()->map->getAttributes()->all());
    }

    // C — Option D visibility

    public function test_option_d_members_see_only_own_score_before_formation_and_everything_after(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $secretary = $members[G::ROLE_SEKRETAR];
        $admin = $this->canonicalActor();
        $outsider = $this->komisijaUser('van');
        $gov = app(G::class);

        $this->score($chair, $application, 50, 'Napomena predsjednika.');

        $this->actingAs($chair->user)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertViewHas('visibleScores', fn ($scores) => $scores->keys()->all() === [$chair->id])
            ->assertViewHas('aggregate', null)
            ->assertViewHas('rankingFormed', false)
            ->assertSee('Predsjednik')
            ->assertSee('Član 1')
            ->assertSee('Član 2')
            ->assertSee('Prosječna ocjena')
            ->assertDontSee('Moja ocjena')
            ->assertDontSee('<select name="criterion_1"', false)
            ->assertDontSee('Preliminarna rang-lista');

        $this->actingAs($secretary->user)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertViewHas('visibleScores', fn ($scores) => $scores->isEmpty())
            ->assertViewHas('ownScore', null)
            ->assertViewHas('aggregate', null)
            ->assertViewHas('members', fn ($visibleMembers) => $visibleMembers->pluck('id')->all() === [$secretary->id])
            ->assertSee('type="number"', false)
            ->assertSee('name="criterion_10"', false)
            ->assertSee('Predsjednik')
            ->assertDontSee('Napomena predsjednika.')
            ->assertDontSee('Preliminarna rang-lista');

        $this->actingAs($admin)->get(route('evaluation.create', $application))->assertForbidden();
        $this->assertCount(0, $gov->visibleScores($admin, $application));
        $this->assertCount(0, $gov->visibleScores($outsider, $application));
        $this->assertCount(0, $gov->visibleScores($secretary->user, $application));
        $this->assertFalse($gov->aggregatesVisibleTo($chair->user, $competition));
        $this->assertFalse($this->scoring()->canonicalPreliminaryRankingView($competition, $chair->user)['visible']);
        $this->assertFalse($this->scoring()->canonicalPreliminaryRankingView($competition, $admin)['visible']);

        $this->score($secretary, $application, 40);
        $this->assertCount(1, $gov->visibleScores($secretary->user, $application));
        $this->assertFalse($this->scoring()->canonicalRankingIsFormed($competition));
        $this->score($members[G::ROLE_SPOLJASNJI], $application, 45);
        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));

        $this->actingAs($secretary->user)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertViewHas('visibleScores', fn ($scores) => $scores->count() === 3)
            ->assertViewHas('aggregate', fn ($aggregate) => $aggregate['final_score_display'] === '45.00')
            ->assertDontSee('Preliminarna rang-lista')
            ->assertSee('Prosječna ocjena');
        $this->actingAs($secretary->user)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('Preliminarna rang-lista')
            ->assertSee('45.00')
            ->assertDontSee('Evidentiraj');
        $this->assertCount(3, $gov->visibleScores($admin, $application));
        $this->assertCount(0, $gov->visibleScores($outsider, $application));
        $this->assertTrue($this->scoring()->canonicalPreliminaryRankingView($competition, $admin)['visible']);
        $this->assertFalse($this->scoring()->canonicalPreliminaryRankingView($competition, $outsider)['visible']);
    }

    public function test_mmsp_ranking_page_stays_closed_until_formation_and_lists_the_claim_subsidy(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $secretary = $members[G::ROLE_SEKRETAR];
        $external = $members[G::ROLE_SPOLJASNJI];
        $application->forceFill(['business_plan_name' => null])->save();
        $localLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::AUTHENTIC_LOCAL);
        $digitalLabel = CanonicalSubsidyType::label(CanonicalSubsidyType::DIGITALIZATION);
        $this->actingAs($chair->user)->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Preliminarna rang-lista — MMSP — '.$competition->title)
            ->assertSee('Vrsta subvencije')
            ->assertDontSee('Naziv biznis plana')
            ->assertDontSee('Naziv plana ulaganja')
            ->assertSee($localLabel);

        $second = $this->finalApplication($competition, [
            'business_plan_name' => null,
            'claim_subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
        ]);
        $second->update(['user_id' => $application->user_id]);
        $second->finalClaim->update(['user_id' => $application->user_id]);
        $this->complete($second, $members);

        $this->actingAs($secretary->user)->get(route('evaluation.index', ['competition_id' => $competition->id]))
            ->assertOk()
            ->assertSee('Vrsta subvencije')
            ->assertDontSee('Naziv biznis plana')
            ->assertDontSee('Naziv plana ulaganja')
            ->assertSee($localLabel)
            ->assertSee($digitalLabel);

        $this->score($chair, $application, 50);
        $this->score($chair, $second, 50);
        foreach ([$chair, $secretary, $external] as $member) {
            $this->actingAs($member->user)->get(route('evaluation.mmsp-ranking', $competition))
                ->assertOk()
                ->assertSee(S::CANONICAL_CYCLE_INCOMPLETE_MESSAGE)
                ->assertDontSee('50.00')
                ->assertDontSee('Ocjena /50')
                ->assertDontSee('Evidentiraj');
        }
        $this->actingAs($this->komisijaUser('van-rang'))->get(route('evaluation.mmsp-ranking', $competition))->assertForbidden();
        $this->actingAs($chair->user)->get(route('evaluation.mmsp-ranking', $this->competition($competition->commission, 'omladinsko')))->assertForbidden();
        $this->actingAs($chair->user)->get(route('evaluation.mmsp-ranking', $this->competition($competition->commission, 'zensko')))->assertForbidden();
        $this->actingAs($chair->user)->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Naziv biznis plana')
            ->assertDontSee('Naziv plana ulaganja')
            ->assertDontSee('Vrsta subvencije');

        $this->score($secretary, $application, 40);
        $this->score($secretary, $second, 40);
        $this->score($external, $application, 45);
        $this->score($external, $second, 45);
        $this->actingAs($chair->user)->get(route('evaluation.mmsp-ranking', $competition))->assertOk();
        $formedAt = $competition->fresh()->canonical_ranking_formed_at?->toIso8601String();
        $position = $application->fresh()->ranking_position;
        $this->assertNotNull($formedAt);

        $this->actingAs($chair->user)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('Preliminarna rang-lista')
            ->assertSee('RANG LISTA PLANOVA ULAGANJA')
            ->assertSee('images/srednji_grb.png', false)
            ->assertSee('Sekretarijat za razvoj preduzetništva')
            ->assertSee('privreda@kotor.me')
            ->assertSee('45.00 / 50', false)
            ->assertDontSee('RANG LISTA BIZNIS PLANOVA')
            ->assertDontSee('images/coat-of-arms.png', false)
            ->assertDontSee('data-testid="mmsp-ranking-print"', false)
            ->assertSee('Zaključak komisije i obrazloženje')
            ->assertSee('Sačuvaj zaključak')
            ->assertSee('name="decision" value="support"', false)
            ->assertSee('name="decision" value="reject"', false)
            ->assertSee('Ukupna vrijednost ulaganja')
            ->assertSee('Tražena subvencija')
            ->assertSee('Maksimalni dozvoljeni iznos')
            ->assertSee('Raspoloživa sredstva za ovu prijavu')
            ->assertSee('Ukupan budžet')
            ->assertSee('Zbir evidentirane podrške')
            ->assertSee('Preostala sredstva')
            ->assertDontSee('<select name="decision"', false)
            ->assertDontSee('data-mmsp-decision checked', false)
            ->assertSee('table-layout: fixed', false)
            ->assertSee('class="mmsp-col-decision"', false);
        $this->actingAs($secretary->user)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('45.00')
            ->assertDontSee('Sačuvaj zaključak');
        $this->actingAs($external->user)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('45.00')
            ->assertDontSee('Sačuvaj zaključak');
        $this->actingAs($chair->user)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertSee('id="mmsp-p3-print"', false)
            ->assertDontSee('data-testid="mmsp-ranking-title"', false);

        $this->assertSame($position, $application->fresh()->ranking_position);
        $this->assertSame($formedAt, $competition->fresh()->canonical_ranking_formed_at?->toIso8601String());
    }

    public function test_outcome_and_legacy_ranking_routes_stay_closed_for_canonical(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $this->scoreAll($members, $application, [40, 40, 40]);
        $admin = $this->canonicalActor();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;

        $this->actingAs($admin)->get(route('admin.competitions.ranking', $competition))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.competitions.select-winners', $competition), ['application_ids' => [$application->id]])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.competitions.decision', $competition))->assertForbidden();
        $this->actingAs($chair)->post(route('evaluation.store-decision', $application), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($chair)->post(route('evaluation.sign-decision', $application))->assertForbidden();
        $this->actingAs($chair)->get(route('evaluation.show', $application))->assertRedirect(route('evaluation.create', $application));
        $this->actingAs($chair)->get(route('evaluation.index'))->assertOk();

        $fresh = $application->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertNull($fresh->commission_decision);
        $this->assertFalse($competition->fresh()->hasChairmanCompletedDecisions());
    }

    // D — cycle completion

    public function test_cycle_completes_only_when_all_three_seats_scored_every_eligible_application(): void
    {
        [, $members, $competition, [$first, $second]] = $this->readyCompetition(2);

        $this->score($members[G::ROLE_PREDSJEDNIK], $first, 40);
        $this->assertFalse($this->scoring()->isCanonicalIndividualScoringCycleComplete($competition->fresh()));
        $this->score($members[G::ROLE_SEKRETAR], $first, 40);
        $this->assertFalse($this->scoring()->isCanonicalIndividualScoringCycleComplete($competition->fresh()));
        $this->score($members[G::ROLE_SPOLJASNJI], $first, 40);
        $this->assertFalse($this->scoring()->isCanonicalIndividualScoringCycleComplete($competition->fresh()));
        $this->assertSame(S::CANONICAL_CYCLE_INCOMPLETE_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));
        $this->assertFalse($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertNull($first->fresh()->ranking_position);
        $this->assertNull($first->fresh()->final_score_calc);

        $this->score($members[G::ROLE_PREDSJEDNIK], $second, 30);
        $this->score($members[G::ROLE_SEKRETAR], $second, 30);
        $this->assertFalse($this->scoring()->isCanonicalIndividualScoringCycleComplete($competition->fresh()));
        $this->score($members[G::ROLE_SPOLJASNJI], $second, 30);

        $this->assertTrue($this->scoring()->isCanonicalIndividualScoringCycleComplete($competition->fresh()));
        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertSame(1, (int) $first->fresh()->ranking_position);
        $this->assertSame(2, (int) $second->fresh()->ranking_position);
    }

    public function test_pending_review_and_open_complaint_window_block_formation_and_eliminated_plan_is_not_ranked(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $scored = $this->finalApplication($competition);
        $other = $this->finalApplication($competition);
        $this->complete($scored, $members);
        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($other, $members[G::ROLE_PREDSJEDNIK]->user, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        $this->scoreAll($members, $scored, [42, 42, 42]);

        $this->assertSame(S::CANONICAL_REVIEW_UNRESOLVED_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));
        $this->assertFalse($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertSame(CanonicalReviewState::COMPLAINT_ELIGIBLE, CanonicalReviewState::resolve($other->fresh()));
        $this->assertFalse($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertSame(S::CANONICAL_REVIEW_UNRESOLVED_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));

        Carbon::setTestNow(Carbon::parse('2026-09-13 10:00:01', 'Europe/Belgrade'));
        $this->assertSame(CanonicalReviewState::INCOMPLETE, CanonicalReviewState::resolve($other->fresh()));
        $this->assertTrue($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));

        $this->assertSame(1, (int) $scored->fresh()->ranking_position);
        $this->assertNull($other->fresh()->ranking_position);
        $this->assertNull($other->fresh()->final_score);
        $this->assertNull($other->fresh()->final_score_calc);
        $this->assertSame('submitted', $other->fresh()->status);
    }

    public function test_unsent_incomplete_notice_blocks_preliminary_ranking(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $scored = $this->finalApplication($competition, ['business_plan_name' => 'Plan spreman za rang']);
        $waiting = $this->finalApplication($competition, ['business_plan_name' => 'Plan bez poslatog obavještenja']);
        $this->complete($scored, $members);
        $fake = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->assertTrue(app(CompletenessAssessmentService::class)
            ->record($waiting, $members[G::ROLE_PREDSJEDNIK]->user, ApplicationCompletenessAssessment::INCOMPLETE, 'Nedostaje prilog.')->succeeded);
        Mail::swap($fake);

        $assessment = ApplicationCompletenessAssessment::query()->where('application_id', $waiting->id)->sole();
        $this->assertNull($assessment->notice_sent_at);
        $this->assertSame(CanonicalReviewState::INCOMPLETE, CanonicalReviewState::resolve($waiting->fresh()));
        $this->assertTrue(CanonicalReviewState::blocksPreliminaryRanking($waiting->fresh()));
        $this->assertFalse(app(G::class)->administrativeReviewReleased($competition->fresh()));

        Carbon::setTestNow(Carbon::parse('2026-09-20 10:00:00', 'Europe/Belgrade'));
        $this->assertSame(S::CANONICAL_REVIEW_UNRESOLVED_MESSAGE, $this->scoring()->canonicalCycleBlockReason($competition->fresh()));
        $this->assertFalse($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertFalse($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertNull($competition->fresh()->canonical_ranking_formed_at);
        $this->assertNull($scored->fresh()->ranking_position);
        $this->assertNull($scored->fresh()->final_score);
        $this->assertSame('submitted', $waiting->fresh()->status);
    }

    // E — aggregate

    public function test_aggregate_uses_exact_criterion_averages_full_precision_and_separate_display(): void
    {
        [, $members, , [$application]] = $this->readyCompetition();
        $this->scoreWith($members[G::ROLE_PREDSJEDNIK], $application, $this->uniformCriteria(5));
        $this->scoreWith($members[G::ROLE_SEKRETAR], $application, $this->uniformCriteria(4));
        $this->scoreWith($members[G::ROLE_SPOLJASNJI], $application, array_merge($this->uniformCriteria(4), ['criterion_1' => 5]));

        $aggregate = $this->scoring()->aggregateCanonicalApplication($application->fresh());

        $this->assertSame(14, $aggregate['criterion_sums'][1]);
        $this->assertSame(13, $aggregate['criterion_sums'][2]);
        $this->assertSame('4.6666666666', $aggregate['criterion_averages'][1]);
        foreach (range(2, 10) as $criterion) {
            $this->assertSame('4.3333333333', $aggregate['criterion_averages'][$criterion]);
        }
        $this->assertSame(131, $aggregate['total_points']);
        $this->assertSame('43.6666666666', $aggregate['final_score_full']);
        $this->assertSame('43.67', $aggregate['final_score_display']);

        $sumOfAverages = array_reduce($aggregate['criterion_averages'], fn (string $carry, string $avg) => bcadd($carry, $avg, 10), '0');
        $this->assertSame(0, bccomp($sumOfAverages, $aggregate['final_score_full'], 8));

        $fresh = $application->fresh();
        $this->assertSame('43.6666666666', (string) $fresh->final_score_calc);
        $this->assertSame('43.67', (string) $fresh->final_score);
        $this->assertNotSame((string) $fresh->final_score, (string) $fresh->final_score_calc);
    }

    // F — threshold

    public function test_below_thirty_is_rejected_on_formation_and_exactly_thirty_stays_for_the_commission(): void
    {
        [, $members, $competition, [$below, $exact, $top]] = $this->readyCompetition(3);
        $this->scoreAll($members, $below, [30, 30, 29]);
        $this->scoreAll($members, $exact, [30, 30, 30]);
        $this->scoreAll($members, $top, [50, 50, 50]);

        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));

        $belowAggregate = $this->scoring()->aggregateCanonicalApplication($below->fresh());
        $exactAggregate = $this->scoring()->aggregateCanonicalApplication($exact->fresh());
        $this->assertSame('29.6666666666', $belowAggregate['final_score_full']);
        $this->assertSame('29.67', $belowAggregate['final_score_display']);
        $this->assertFalse($belowAggregate['meets_support_threshold']);
        $this->assertSame('30.0000000000', $exactAggregate['final_score_full']);
        $this->assertTrue($exactAggregate['meets_support_threshold']);

        $belowFresh = $below->fresh();
        $this->assertSame(1, (int) $top->fresh()->ranking_position);
        $this->assertSame(2, (int) $exact->fresh()->ranking_position);
        $this->assertSame(3, (int) $belowFresh->ranking_position);
        $this->assertSame('29.6666666666', (string) $belowFresh->final_score_calc);
        $this->assertSame('29.67', (string) $belowFresh->final_score);
        $this->assertSame('rejected', $belowFresh->status);
        $this->assertSame(CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_BELOW_30], $belowFresh->rejection_reason);
        $this->assertNull($belowFresh->commission_decision);

        $outcome = CanonicalOutcome::query()->where('application_id', $below->id)->firstOrFail();
        $this->assertSame(CanonicalOutcome::REJECT, $outcome->decision);
        $this->assertSame(CanonicalOutcome::REASON_BELOW_30, $outcome->rejection_reason);
        $this->assertNull($outcome->approved_amount);
        $this->assertNull($outcome->confirmed_at);
        $this->assertNull(CanonicalFinalRanking::query()->where('competition_id', $competition->id)->first());

        foreach ([$exact, $top] as $application) {
            $fresh = $application->fresh();
            $this->assertSame('submitted', $fresh->status);
            $this->assertNull($fresh->rejection_reason);
            $this->assertNull($fresh->commission_decision);
            $this->assertNull(CanonicalOutcome::query()->where('application_id', $application->id)->first());
        }

        $rows = $this->scoring()->canonicalPreliminaryRankingView($competition, $members[G::ROLE_SEKRETAR]->user)['rows'];
        $this->assertSame([$top->id, $exact->id, $below->id], $rows->map(fn ($row) => $row['application']->id)->all());
        $this->assertSame([true, true, false], $rows->pluck('meets_support_threshold')->all());

        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $page = $this->actingAs($chair)->get(route('evaluation.mmsp-ranking', $competition))->assertOk();
        $html = $page->getContent();
        $line = strpos($html, 'Ispod praga od 30 bodova');
        $score = strpos($html, '29.67 / 50');
        $this->assertNotFalse($line);
        $this->assertNotFalse($score);
        $this->assertGreaterThan($line, $score);
        $page->assertDontSee(route('evaluation.canonical-outcome.draft', [$competition, $below]), false);
        $page->assertSee(route('evaluation.canonical-outcome.draft', [$competition, $exact]), false);
        $page->assertSee(route('evaluation.canonical-outcome.draft', [$competition, $top]), false);

        $before = $outcome->fresh()->getAttributes();
        $this->actingAs($chair)->from(route('evaluation.mmsp-ranking', $competition))
            ->post(route('evaluation.canonical-outcome.draft', [$competition, $below]), [
                'decision' => 'reject',
                'reason' => CanonicalOutcome::REASON_BELOW_30,
                'justification' => 'Ručni zaključak.',
            ])
            ->assertRedirect(route('evaluation.mmsp-ranking', $competition))
            ->assertSessionHasErrors(['canonical_outcome' => CanonicalOutcomeService::BELOW_THRESHOLD_AUTOMATIC_MESSAGE]);
        $this->assertSame($before, $outcome->fresh()->getAttributes());
        $this->assertSame('29.6666666666', (string) $below->fresh()->final_score_calc);
        $this->assertSame(3, (int) $below->fresh()->ranking_position);
    }

    // G — ranking

    public function test_ranking_orders_by_full_precision_with_shared_ranks_and_is_idempotent(): void
    {
        [, $members, $competition, [$fourth, $tieB, $tieA, $first]] = $this->readyCompetition(4);
        $this->scoreAll($members, $fourth, [40, 40, 40]);
        $this->scoreAll($members, $tieB, [45, 45, 45]);
        $this->scoreAll($members, $tieA, [50, 45, 40]);
        $this->scoreAll($members, $first, [50, 50, 50]);

        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));
        $this->assertSame(1, (int) $first->fresh()->ranking_position);
        $this->assertSame(2, (int) $tieB->fresh()->ranking_position);
        $this->assertSame(2, (int) $tieA->fresh()->ranking_position);
        $this->assertSame(4, (int) $fourth->fresh()->ranking_position);
        $this->assertSame((string) $tieA->fresh()->final_score_calc, (string) $tieB->fresh()->final_score_calc);

        $rows = $this->scoring()->canonicalPreliminaryRankingView($competition, $members[G::ROLE_PREDSJEDNIK]->user)['rows'];
        $this->assertSame([1, 2, 2, 4], $rows->pluck('rank')->all());
        $this->assertSame([$first->id, $tieB->id, $tieA->id, $fourth->id], $rows->map(fn ($row) => $row['application']->id)->all());
        $this->assertSame([false, true, true, false], $rows->pluck('shared')->all());

        $formedAt = (string) Competition::query()->whereKey($competition->id)->value('canonical_ranking_formed_at');
        $applicationsBefore = Application::query()->orderBy('id')->get()->map->getAttributes()->all();
        $scoresBefore = EvaluationScore::query()->orderBy('id')->get()->map->getAttributes()->all();

        Carbon::setTestNow(Carbon::parse('2026-09-10 12:00:00', 'Europe/Belgrade'));
        $this->assertTrue($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertTrue($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->actingAs($members[G::ROLE_SEKRETAR]->user)->get(route('evaluation.create', $first))->assertOk();

        $this->assertSame($formedAt, (string) Competition::query()->whereKey($competition->id)->value('canonical_ranking_formed_at'));
        $this->assertSame($applicationsBefore, Application::query()->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertSame($scoresBefore, EvaluationScore::query()->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertTrue(Application::query()->get()->every(fn (Application $application) => $application->status === 'submitted'));
    }

    public function test_ranking_helper_shares_true_ties_and_separates_display_equal_values(): void
    {
        $ranked = CompetitionRanking::rank([13 => '40', 12 => '45.0000000000', 11 => '50', 10 => '45']);
        $this->assertSame([11, 10, 12, 13], array_column($ranked, 'id'));
        $this->assertSame([1, 2, 2, 4], array_column($ranked, 'rank'));
        $this->assertSame($ranked, CompetitionRanking::rank([10 => '45', 11 => '50', 12 => '45.0000000000', 13 => '40']));

        $this->assertSame('31.33', CompetitionRanking::roundHalfUp('31.3340000000'));
        $this->assertSame('31.33', CompetitionRanking::roundHalfUp('31.3330000000'));
        $this->assertSame([1 => 1, 2 => 2], CompetitionRanking::positions([2 => '31.3330000000', 1 => '31.3340000000']));
        $this->assertSame([1 => 1, 2 => 2], CompetitionRanking::positions([1 => '45.0000000001', 2 => '45']));

        $this->assertSame('29.67', CompetitionRanking::roundHalfUp('29.6666666666'));
        $this->assertSame('30.01', CompetitionRanking::roundHalfUp('30.005'));
        $this->assertSame('30.00', CompetitionRanking::roundHalfUp('30.0049999999'));
    }

    public function test_formed_ranking_is_frozen_against_new_scores_and_rewrites(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $this->scoreAll($members, $application, [44, 44, 44]);
        $this->assertTrue($this->scoring()->canonicalRankingIsFormed($competition));
        $formedAt = (string) Competition::query()->whereKey($competition->id)->value('canonical_ranking_formed_at');
        $rankedBefore = $application->fresh()->getAttributes();

        $late = $this->finalApplication($competition->fresh());
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $this->assertSame(
            CompletenessAssessmentService::STAGE_LOCKED_MESSAGE,
            app(CompletenessAssessmentService::class)->record($late, $chair->user, ApplicationCompletenessAssessment::COMPLETE)->error
        );

        // Even a COMPLETE row that already exists for a late application must not reopen scoring.
        $basis = app(\App\Services\Competitions\CanonicalReviewBasis::class);
        $snapshot = $basis->snapshot($late->fresh());
        ApplicationCompletenessAssessment::query()->create([
            'application_id' => $late->id,
            'competition_id' => $competition->id,
            'outcome' => ApplicationCompletenessAssessment::COMPLETE,
            'catalog_key' => 'canonical_mmsp_document_catalog',
            'recorded_by_user_id' => $chair->user_id,
            'evidence_snapshot' => $snapshot,
            'evidence_fingerprint' => $basis->fingerprint($snapshot),
            'recorded_at' => now(),
        ]);

        $this->assertSame(S::CANONICAL_RANKING_FROZEN_MESSAGE, $this->scoring()->canonicalScoreWriteBlockReason($chair->user, $late->fresh()));
        $this->assertForbiddenWith(S::CANONICAL_RANKING_FROZEN_MESSAGE, fn () => $this->score($chair, $late, 50));
        $this->actingAs($chair->user)
            ->post(route('evaluation.store', $late), array_merge($this->criteriaSumming(50), ['scoring_confirmed' => '1']))
            ->assertForbidden();

        $this->assertTrue($this->scoring()->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
        $this->assertSame($formedAt, (string) Competition::query()->whereKey($competition->id)->value('canonical_ranking_formed_at'));
        $this->assertSame($rankedBefore, $application->fresh()->getAttributes());
        $this->assertNull($late->fresh()->ranking_position);
        $this->assertSame(0, EvaluationScore::query()->where('application_id', $late->id)->count());
    }

    private function scoring(): S
    {
        return app(S::class);
    }

    private function assertForbiddenWith(string $message, callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected a 403 response.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertSame($message, $exception->getMessage());
        }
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
     * @return array<string, int>
     */
    private function uniformCriteria(int $value): array
    {
        return $this->criteriaSumming($value * 10);
    }

    private function score(CommissionMember $member, Application $application, int $total, ?string $notes = null): EvaluationScore
    {
        return $this->scoreWith($member, $application, $this->criteriaSumming($total), $notes);
    }

    /**
     * @param  array<string, int>  $criteria
     */
    private function scoreWith(CommissionMember $member, Application $application, array $criteria, ?string $notes = null): EvaluationScore
    {
        return $this->scoring()->recordCanonicalFinalScore(
            Application::query()->findOrFail($application->id),
            $member->user,
            $criteria,
            $notes,
            true,
        );
    }

    /**
     * @param  array<string, CommissionMember>  $members
     * @param  array{0: int, 1: int, 2: int}  $totals  seat 1, 2, 3
     */
    private function scoreAll(array $members, Application $application, array $totals): void
    {
        $this->score($members[G::ROLE_PREDSJEDNIK], $application, $totals[0]);
        $this->score($members[G::ROLE_SEKRETAR], $application, $totals[1]);
        $this->score($members[G::ROLE_SPOLJASNJI], $application, $totals[2]);
    }

    public function test_p3_uses_the_m3_table_and_shows_each_administrative_answer(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition, ['business_plan_name' => 'Naziv koji nije vrsta subvencije']);
        $application->user->update(['name' => 'Profil Izmijenjen']);
        CanonicalApplicantForm::query()->create([
            'application_id' => $application->id,
            'legal_form' => CanonicalLegalForm::PREDUZETNIK,
            'person_name' => 'Ana Anić',
            'company_name' => 'Društvo koje se ne prikazuje',
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
        ])->forceFill(['frozen_at' => now()])->save();
        $application->finalClaim->update(['subsidy_type' => CanonicalSubsidyType::INNOVATIVE]);
        $this->confirmOrdinarySession($competition);

        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->actingAs($chair)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertSee('Obrazac P3')
            ->assertSee(MmspP3Form::FORM_TITLE)
            ->assertSee('Ana Anić')
            ->assertSee(CanonicalSubsidyType::label(CanonicalSubsidyType::INNOVATIVE))
            ->assertDontSee('Profil Izmijenjen')
            ->assertDontSee('Društvo koje se ne prikazuje')
            ->assertDontSee('Naziv koji nije vrsta subvencije')
            ->assertDontSee(CanonicalSubsidyType::label(CanonicalSubsidyType::DIGITALIZATION))
            ->assertSee('type="number"', false)
            ->assertSee('KRITERIJUMI ZA OCJENU', false)
            ->assertDontSee('<select name="criterion_1"', false)
            ->assertSee('id="mmsp-p3-print"', false)
            ->assertDontSee('Planovi ulaganja koji ostvare manje od 30 bodova ne mogu biti podržani.')
            ->assertSee('UKUPAN ZBIR', false)
            ->assertSee('3. Da li su ispunjeni formalni uslovi za kandidovanje plana ulaganja (potpuna dokumentacija)?')
            ->assertSee(MmspP3Form::ARTICLE20_HEADING)
            ->assertSee(MmspP3Form::CRITERIA['report']['statement'])
            ->assertSee(MmspP3Form::CRITERIA['related']['statement'])
            ->assertSee('>Da<', false)
            ->assertSee('>Ne*<', false)
            ->assertSee(MmspP3Form::NE_STAR_FOOTNOTE)
            ->assertSee('Potvrdi administrativnu provjeru')
            ->assertSee('Napomena')
            ->assertDontSee('3. Dokumentacija je potpuna')
            ->assertDontSee('Dostavljen je izvještaj o prethodnoj realizaciji, ako je obavezan')
            ->assertDontSee('Plan ulaganja se odnosi na vrstu subvencije');
        $openHtml = $this->actingAs($chair)->get(route('evaluation.create', $application))->assertOk()->getContent();
        $questionAt = strpos($openHtml, '3. Da li su ispunjeni formalni uslovi za kandidovanje plana ulaganja (potpuna dokumentacija)?');
        $headingAt = strpos($openHtml, MmspP3Form::ARTICLE20_HEADING);
        $reportAt = strpos($openHtml, MmspP3Form::CRITERIA['report']['statement']);
        $relatedAt = strpos($openHtml, MmspP3Form::CRITERIA['related']['statement']);
        $this->assertNotFalse($questionAt);
        $this->assertLessThan($headingAt, $questionAt);
        $this->assertLessThan($reportAt, $headingAt);
        $this->assertLessThan($relatedAt, $reportAt);
        $this->assertSame(
            ['dokumentacija nije potpuna', 'nije dostavljen obavezan izvještaj o prethodnoj realizaciji', 'plan ulaganja se ne odnosi na vrstu subvencije'],
            array_column(MmspP3Form::CRITERIA, 'fail_phrase')
        );

        $this->actingAs($chair)
            ->post(route('evaluation.completeness', $application), [
                'criterion_documentation' => 'ne',
                'criterion_report' => 'da',
                'criterion_related' => 'da',
                'notes' => 'Nedostaje obavezni prilog.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('application_completeness_assessments', [
            'application_id' => $application->id,
            'outcome' => ApplicationCompletenessAssessment::INCOMPLETE,
        ]);
        $stored = ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->first();
        $this->assertEquals([
            'documentation' => 'ne',
            'report' => 'da',
            'related' => 'da',
        ], $stored->criterion_answers);
        $this->assertStringStartsWith('Nije ispunjeno: dokumentacija nije potpuna', (string) $stored->notes);

        $locked = $this->actingAs($chair)->get(route('evaluation.create', $application->fresh()))
            ->assertOk()
            ->assertDontSee('Potvrdi administrativnu provjeru')
            ->assertSee('Ne*')
            ->assertSee('Nedostaje obavezni prilog.')
            ->assertSee(MmspP3Form::RESULT_FAIL)
            ->assertSee('id="mmsp-p3-print"', false)
            ->assertSee('UKUPAN ZBIR', false)
            ->assertSee('3. Da li su ispunjeni formalni uslovi za kandidovanje plana ulaganja (potpuna dokumentacija)?')
            ->assertSee(MmspP3Form::ARTICLE20_HEADING)
            ->assertSee(MmspP3Form::CRITERIA['report']['statement'])
            ->assertSee(MmspP3Form::CRITERIA['related']['statement'])
            ->assertSee(MmspP3Form::NE_STAR_FOOTNOTE);
        $this->assertSame(2, substr_count($locked->getContent(), '<strong>Da</strong>'));

        $this->actingAs($members[G::ROLE_SEKRETAR]->user)
            ->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertSee('Ne*')
            ->assertSee('Nedostaje obavezni prilog.')
            ->assertDontSee('Potvrdi administrativnu provjeru');

        $company = $this->finalApplication($competition);
        CanonicalApplicantForm::query()->create([
            'application_id' => $company->id,
            'legal_form' => CanonicalLegalForm::DRUSTVO,
            'person_name' => 'Odgovorno lice',
            'company_name' => 'Kotor MMSP d.o.o.',
        ])->forceFill(['frozen_at' => now()])->save();

        $this->actingAs($chair)->get(route('evaluation.create', $company))
            ->assertOk()
            ->assertSee('Kotor MMSP d.o.o.')
            ->assertDontSee('Odgovorno lice');
    }

    public function test_p3_shows_only_the_members_own_total_until_the_ranking_and_prints_apart_from_it(): void
    {
        [, $members, $competition, [$application]] = $this->readyCompetition();
        $chair = $members[G::ROLE_PREDSJEDNIK];
        $secretary = $members[G::ROLE_SEKRETAR];

        $this->actingAs($secretary->user)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertSee('id="mmsp-p3-print"', false);

        $this->score($chair, $application, 50, 'Napomena predsjednika.');

        $chairPage = $this->actingAs($chair->user)->get(route('evaluation.create', $application))->assertOk();
        $chairPage->assertSee('id="mmsp-p3-print"', false)
            ->assertSee('printMmspSection', false)
            ->assertSee('Napomena predsjednika.');
        $chairRow = $this->finalScoreRow($chairPage->getContent());
        $this->assertStringContainsString('>50<', $chairRow);
        $this->assertStringNotContainsString('45.00', $chairRow);

        $secretaryPage = $this->actingAs($secretary->user)->get(route('evaluation.create', $application))->assertOk();
        $secretaryPage->assertDontSee('Napomena predsjednika.')
            ->assertSee('id="mmsp-p3-print"', false);
        $this->assertStringNotContainsString('>50<', $this->finalScoreRow($secretaryPage->getContent()));

        $this->score($secretary, $application, 40, 'Napomena sekretara.');
        $midPage = $this->actingAs($secretary->user)->get(route('evaluation.create', $application))->assertOk();
        $midPage->assertSee('Član mjesta '.$secretary->canonical_seat_no, false)
            ->assertSee('Napomena sekretara.')
            ->assertDontSee('Napomena predsjednika.')
            ->assertSee('id="mmsp-p3-print"', false);
        $midRow = $this->finalScoreRow($midPage->getContent());
        $this->assertStringContainsString('>40<', $midRow);
        $this->assertStringNotContainsString('>50<', $midRow);

        $this->score($members[G::ROLE_SPOLJASNJI], $application, 45);
        $open = $this->actingAs($secretary->user)->get(route('evaluation.create', $application))->assertOk();
        $open->assertSee('Napomena predsjednika.')
            ->assertSee('Napomena sekretara.')
            ->assertDontSee('Preliminarna rang-lista')
            ->assertDontSee('class="form-card mmsp-p3-ranking"', false)
            ->assertSee('class="form-card mmsp-p3-form"', false)
            ->assertSee('id="mmsp-p3-print"', false)
            ->assertSee('function printMmspSection', false)
            ->assertSee('mmsp-p3-ranking { display: none !important; }', false)
            ->assertSee('body.mmsp-print-ranking .mmsp-p3-form { display: none !important; }', false);
        $this->actingAs($secretary->user)->get(route('evaluation.mmsp-ranking', $competition))
            ->assertOk()
            ->assertSee('Preliminarna rang-lista')
            ->assertSee('45.00 / 50', false)
            ->assertDontSee('data-testid="mmsp-ranking-print"', false)
            ->assertDontSee('id="mmsp-p3-print"', false);
        $openRow = $this->finalScoreRow($open->getContent());
        $this->assertStringContainsString('>50<', $openRow);
        $this->assertStringContainsString('>40<', $openRow);
        $this->assertStringContainsString('>45<', $openRow);
        $this->assertStringContainsString('45.00', $openRow);
    }

    public function test_p3_does_not_invent_historical_answers_and_keeps_them_after_an_accepted_complaint(): void
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $historical = $this->finalApplication($competition);
        $this->confirmOrdinarySession($competition);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $notes = 'Nije ispunjeno: dokumentacija nije potpuna';
        $recorded = app(CompletenessAssessmentService::class)->record(
            $historical,
            $chair,
            ApplicationCompletenessAssessment::INCOMPLETE,
            $notes,
        );
        $this->assertTrue($recorded->succeeded, (string) $recorded->error);
        $stored = ApplicationCompletenessAssessment::query()->where('application_id', $historical->id)->first();
        $this->assertNull($stored->criterion_answers);
        $this->assertSame($notes, $stored->notes);
        $presentation = MmspP3Form::administrativePresentation($historical->fresh());
        $this->assertFalse($presentation['answers_recorded']);
        $this->assertSame(array_fill_keys(array_keys(MmspP3Form::CRITERIA), 'Nije označeno'), $presentation['answers']);
        $historicalPage = $this->actingAs($chair)->get(route('evaluation.create', $historical))->assertOk()->getContent();
        $this->assertStringNotContainsString('<strong>Da</strong>', $historicalPage);
        $this->assertStringNotContainsString('<strong>Ne*</strong>', $historicalPage);
        $this->assertStringContainsString('Pojedinačni odgovori nisu evidentirani u zapisu.', $historicalPage);

        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $application = $this->finalApplication($competition);
        $this->confirmOrdinarySession($competition);
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $this->actingAs($chair)
            ->post(route('evaluation.completeness', $application), [
                'criterion_documentation' => 'ne',
                'criterion_report' => 'da',
                'criterion_related' => 'da',
                'notes' => 'Nedostaje obavezni prilog.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $original = ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->first();
        $this->assertEquals([
            'documentation' => 'ne',
            'report' => 'da',
            'related' => 'da',
        ], $original->criterion_answers);
        if ($original->notice_sent_at === null) {
            $original->forceFill([
                'notice_sent_at' => now(),
                'mail_sent_at' => now(),
            ])->save();
        }

        $submitted = app(ComplaintService::class)->submit($application->fresh(), $application->user, 'Tekst prigovora.');
        $this->assertTrue($submitted->succeeded, (string) $submitted->error);
        $complaint = ApplicationComplaint::query()->findOrFail($submitted->recordId);
        $pending = $this->actingAs($chair)->get(route('evaluation.create', $application))->assertOk();
        $pending->assertSee('data-testid="mmsp-complaint"', false)
            ->assertSee('kn-prigovor-card', false)
            ->assertSee('Tekst prigovora.')
            ->assertSee('Prihvati', false)
            ->assertSee('Odbij', false)
            ->assertSee('name="decision"', false)
            ->assertSee('name="decision_notes"', false)
            ->assertSee('Evidentiraj odluku o prigovoru', false);
        $this->actingAs($members[G::ROLE_SEKRETAR]->user)->get(route('evaluation.create', $application))
            ->assertOk()
            ->assertSee('Tekst prigovora.')
            ->assertSee('Odluka o prigovoru još nije evidentirana.')
            ->assertDontSee('Evidentiraj odluku o prigovoru');

        $decided = app(ComplaintService::class)->decide($complaint, $chair, ApplicationComplaint::ACCEPTED, 'Prilog je bio u dosijeu.');
        $this->assertTrue($decided->succeeded, (string) $decided->error);
        $rows = ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertEquals([
            'documentation' => 'ne',
            'report' => 'da',
            'related' => 'da',
        ], $rows[0]->criterion_answers);
        $this->assertSame($original->notes, $rows[0]->notes);
        $this->assertNull($rows[1]->criterion_answers);
        $this->assertSame(ApplicationCompletenessAssessment::COMPLETE, $rows[1]->outcome);

        $accepted = $this->actingAs($chair)->get(route('evaluation.create', $application->fresh()))->assertOk();
        $accepted->assertSee('Prvobitni eliminatorni odgovori')
            ->assertSee('Prvobitni rezultat')
            ->assertSee(MmspP3Form::RESULT_FAIL)
            ->assertSee('Konačni rezultat nakon prigovora')
            ->assertSee(MmspP3Form::RESULT_PASS)
            ->assertSee('Prigovor je prihvaćen.')
            ->assertSee('Prilog je bio u dosijeu.')
            ->assertSee('Nedostaje obavezni prilog.')
            ->assertSee('id="mmsp-p3-print"', false)
            ->assertDontSee('Evidentiraj odluku o prigovoru');
        $this->assertSame(2, substr_count($accepted->getContent(), '<strong>Da</strong>'));
        $this->assertSame(1, substr_count($accepted->getContent(), '<strong>Ne*</strong>'));
    }

    private function rowContaining(string $html, string $needle): string
    {
        $at = strpos($html, $needle);
        $this->assertNotFalse($at, $needle);
        $start = strrpos(substr($html, 0, $at), '<tr');
        $end = strpos($html, '</tr>', $at);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    private function finalScoreRow(string $html): string
    {
        $start = strpos($html, 'id="mmsp-final-score-row"');
        $this->assertNotFalse($start);
        $end = strpos($html, '</tr>', $start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    /**
     * @return array{0: Commission, 1: array<string, CommissionMember>, 2: Competition, 3: list<Application>}
     */
    private function readyCompetition(int $applications = 1): array
    {
        [$commission, $members] = $this->canonicalCommission();
        $competition = $this->competition($commission);
        $created = [];
        for ($i = 0; $i < $applications; $i++) {
            $application = $this->finalApplication($competition);
            $this->complete($application, $members);
            $created[] = $application;
        }
        $this->confirmedSession($competition, $members);

        return [$commission, $members, $competition->fresh(), array_map(fn (Application $a) => $a->fresh(['competition', 'finalClaim']), $created)];
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function complete(Application $application, array $members): void
    {
        $this->confirmOrdinarySession($application->competition);
        $result = app(CompletenessAssessmentService::class)
            ->record($application, $members[G::ROLE_PREDSJEDNIK]->user, ApplicationCompletenessAssessment::COMPLETE);
        $this->assertTrue($result->succeeded, (string) $result->error);
    }

    private function competition(?Commission $commission, string $type = self::CANONICAL): Competition
    {
        return Competition::create([
            'title' => 'Poziv '.$type.' '.uniqid(),
            'type' => $type,
            'status' => 'published',
            'year' => 2026,
            'budget' => 10000,
            'deadline_days' => 20,
            'commission_id' => $commission?->id,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-21',
            'published_at' => '2026-08-01 09:00:00',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function finalApplication(Competition $competition, array $overrides = []): Application
    {
        $owner = User::factory()->create([
            'email' => 'podnosilac-'.uniqid().'@example.test',
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $subsidy = $overrides['claim_subsidy_type'] ?? CanonicalSubsidyType::AUTHENTIC_LOCAL;
        unset($overrides['claim_subsidy_type']);
        $application = Application::create(array_merge([
            'competition_id' => $competition->id,
            'user_id' => $owner->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Plan '.uniqid(),
            'founder_name' => 'Podnosilac',
            'submitted_at' => now(),
            'redni_broj' => Application::query()->where('competition_id', $competition->id)->count() + 1,
        ], $overrides));
        FinalApplicationClaim::query()->create([
            'user_id' => $owner->id,
            'competition_id' => $competition->id,
            'application_id' => $application->id,
            'subsidy_type' => $subsidy,
            'claimed_at' => now(),
        ]);

        return $application->fresh(['competition', 'finalClaim', 'user']);
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function confirmedSession(Competition $competition, array $members): CommissionSession
    {
        $service = app(CanonicalCommissionSessionService::class);
        $result = $service->record($competition, $members[G::ROLE_PREDSJEDNIK]->user, G::PURPOSE_INTERVIEW, now(), [
            $members[G::ROLE_PREDSJEDNIK]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SEKRETAR]->id => G::ATTENDANCE_IN_PERSON,
            $members[G::ROLE_SPOLJASNJI]->id => G::ATTENDANCE_REMOTE,
        ]);
        $this->assertTrue($result->succeeded, (string) $result->error);
        $session = CommissionSession::query()->findOrFail($result->recordId);
        $confirm = $service->confirm($session, $members[G::ROLE_PREDSJEDNIK]->user);
        $this->assertTrue($confirm->succeeded, (string) $confirm->error);

        return $session->fresh();
    }
}
