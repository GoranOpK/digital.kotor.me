<?php

namespace App\Services\Competitions\Outcome;

use App\Models\Application;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalFinalRankingSignature;
use App\Models\CanonicalInvestmentPlan;
use App\Models\CanonicalOutcome;
use App\Models\CommissionMember;
use App\Models\CommissionSession;
use App\Models\Competition;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance;
use App\Services\Competitions\ProcessWriteResult;
use App\Support\CompetitionRanking;
use App\Support\Pib;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Canonical MMSP third-session outcome (KN-SYNC-008).
 *
 * DRAFT: the chair records support or rejection, the approved amount, justification and remarks.
 * Rejection codes are derived from established facts. The first successful save locks that
 * conclusion and, in that same transaction, the applicant status and amount.
 * FINAL CONFIRMATION: one atomic transaction over the complete outcome set.
 *   Lock order: competition → applications (id) → P2 → outcomes → Commission members.
 *   Re-checks ranking, score/rank integrity, below-30, caps, budget, one-support, tie justification and Commission.
 *   Then supported → approved, unsupported → rejected; everything becomes immutable.
 * SIGNATURES: 3/3 valid seats finalize the ranking and prepare the private Predlog snapshot.
 */
final class CanonicalOutcomeService
{
    public const CHAIR_ONLY_MESSAGE = 'Ishod na trećoj sjednici evidentira i potvrđuje predsjednik kanonske Komisije.';

    public const BELOW_THRESHOLD_AUTOMATIC_MESSAGE = 'Prijava ispod praga od 30 bodova je automatski odbijena. Predsjednik ne unosi zaključak za nju.';

    public const RANKING_REQUIRED_MESSAGE = 'Ishod se utvrđuje tek nakon formirane i zaključane preliminarne rang-liste.';

    public const NOT_RANKED_MESSAGE = 'Prijava nije na preliminarnoj rang-listi ovog Poziva.';

    public const ALREADY_CONFIRMED_MESSAGE = 'Ishod je konačno potvrđen. Izmjene nijesu dozvoljene.';

    public const DECISION_LOCKED_MESSAGE = 'Odluka je konačna i ne može se mijenjati.';

    public const DECISION_LOCK_NOTICE = 'Nakon čuvanja odluka je konačna i ne može se mijenjati.';

    public const RANKING_CHANGED_MESSAGE = 'Preliminarna rang-lista ili konačne ocjene ne odgovaraju zaključanim ocjenama. Potvrda je zaustavljena.';

    public const ORPHAN_OUTCOME_MESSAGE = 'Postoji ishod za prijavu koja nije na rang-listi. Potvrda je zaustavljena.';

    public const NOT_CONFIRMED_MESSAGE = 'Konačna rang lista još nije potvrđena.';

    public const ALREADY_FINAL_MESSAGE = 'Konačna rang lista je već potpisana od sva 3 člana Komisije.';

    public const DUPLICATE_SIGNATURE_MESSAGE = 'Ovo mjesto Komisije je već potpisalo konačnu rang listu.';

    public const TEXT_TOO_LONG_MESSAGE = 'Obrazloženje i napomene mogu imati najviše 5000 karaktera.';

    public const MAX_TEXT_LENGTH = 5000;

    public function __construct(
        private readonly CanonicalCommissionGovernance $governance,
        private readonly CanonicalIndividualScoringService $scoring,
        private readonly CanonicalAmountCapPolicy $caps,
        private readonly CanonicalAllocationPolicy $allocation,
        private readonly CanonicalPredlogService $predlog,
    ) {
    }

    /**
     * Frozen ranking facts ordered by rank (id only orders display inside a shared rank).
     *
     * @param  Collection<int, Application>|null  $ranked
     * @return list<CanonicalRankedRow>
     */
    public function rankedRows(Competition $competition, ?Collection $ranked = null): array
    {
        $ranked ??= Application::query()
            ->where('competition_id', $competition->id)
            ->whereNotNull('ranking_position')
            ->get();
        $ranked = (new EloquentCollection($ranked->all()))->loadMissing(['finalClaim', 'canonicalInvestmentPlan']);

        $budget = $this->budget($competition);

        return $ranked
            ->sort(fn (Application $a, Application $b) => [(int) $a->ranking_position, (int) $a->id] <=> [(int) $b->ranking_position, (int) $b->id])
            ->map(function (Application $application) use ($budget) {
                $plan = $application->canonicalInvestmentPlan;
                $frozen = $plan !== null && $plan->isFrozen();
                $subsidyType = $frozen ? $plan->subsidy_type : null;
                $total = $frozen ? (string) $plan->total_investment : null;

                return new CanonicalRankedRow(
                    application: $application,
                    rank: (int) $application->ranking_position,
                    calc: (string) $application->final_score_calc,
                    display: (string) $application->final_score,
                    pib: Pib::normalize($application->finalClaim?->beneficiary_pib) ?? Pib::normalize($application->pib),
                    subsidyType: $subsidyType,
                    totalInvestment: $total,
                    legalMaximum: $this->caps->legalMaximum($budget, $subsidyType, $total),
                    requestedSubsidy: $frozen && $plan->expected_subsidy !== null && bccomp((string) $plan->expected_subsidy, '0', CanonicalAmountCapPolicy::SCALE) > 0
                        ? bcadd((string) $plan->expected_subsidy, '0', CanonicalAmountCapPolicy::SCALE)
                        : null,
                );
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $input  decision, amount, justification, remarks. A posted rejection code is ignored.
     */
    public function recordDraft(Competition $competition, User $actor, int $applicationId, array $input): ProcessWriteResult
    {
        $gate = $this->stageBlockReason($competition);
        if ($gate !== null) {
            return ProcessWriteResult::failed($gate);
        }
        [$chair, $chairReason] = $this->chair($actor, $competition);
        if ($chairReason !== null) {
            return ProcessWriteResult::failed($chairReason);
        }

        $outcome = $this->allocation->normalizeOutcome($input);
        if (mb_strlen((string) $outcome['justification']) > self::MAX_TEXT_LENGTH || mb_strlen((string) $outcome['remarks']) > self::MAX_TEXT_LENGTH) {
            return ProcessWriteResult::failed(self::TEXT_TOO_LONG_MESSAGE);
        }

        try {
            return DB::transaction(function () use ($competition, $actor, $chair, $applicationId, $outcome) {
            $locked = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();
            if (CanonicalFinalRanking::query()->where('competition_id', $locked->id)->exists()) {
                return ProcessWriteResult::failed(self::ALREADY_CONFIRMED_MESSAGE);
            }

            $this->ensureMissingBelowThresholdOutcomes($locked);

            $application = Application::query()
                ->where('competition_id', $locked->id)
                ->whereKey($applicationId)
                ->whereNotNull('ranking_position')
                ->first();
            if ($application === null) {
                return ProcessWriteResult::failed(self::NOT_RANKED_MESSAGE);
            }

            Application::query()
                ->where('competition_id', $locked->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $drafts = CanonicalOutcome::query()->where('competition_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            $rows = $this->rankedRows($locked);
            $row = null;
            foreach ($rows as $ranked) {
                if ($ranked->id() === (int) $application->id) {
                    $row = $ranked;
                    break;
                }
            }
            if ($row === null) {
                return ProcessWriteResult::failed(self::NOT_RANKED_MESSAGE);
            }
            if ($row->belowThreshold()) {
                return ProcessWriteResult::failed(self::BELOW_THRESHOLD_AUTOMATIC_MESSAGE);
            }
            $existing = $drafts->first(fn (CanonicalOutcome $draft) => (int) $draft->application_id === (int) $application->id);
            if ($existing?->isIndividuallyLocked()) {
                return ProcessWriteResult::failed(self::DECISION_LOCKED_MESSAGE);
            }

            $recorded = $this->outcomeMap($drafts);
            $budget = $this->budget($locked);
            if ($outcome['decision'] === CanonicalOutcome::SUPPORT) {
                $blocked = $this->allocation->betterUnresolvedSamePibBlockReason($row, $rows, $recorded)
                    ?? $this->allocation->duplicateSupportBlockReason($row, $rows, $recorded);
                if ($blocked !== null) {
                    return ProcessWriteResult::failed($blocked);
                }
                $room = $this->allocation->supportRoomFor($budget, $rows, $recorded, $row);
                if ($room['block'] !== null) {
                    return ProcessWriteResult::failed($room['block']);
                }
                $remaining = $room['room'];
            } else {
                $outcome['reason'] = $this->allocation->automaticRejectionReason($row, $rows, $recorded, $budget);
                $remaining = null;
            }

            $reason = $this->allocation->rowBlockReason($row, $outcome, $remaining);
            if ($reason !== null) {
                return ProcessWriteResult::failed($reason);
            }

            $record = $existing ?? new CanonicalOutcome();
            $record->forceFill([
                'competition_id' => $locked->id,
                'application_id' => $application->id,
                'decision' => $outcome['decision'],
                'approved_amount' => $outcome['decision'] === CanonicalOutcome::SUPPORT ? $outcome['amount'] : null,
                'rejection_reason' => $outcome['decision'] === CanonicalOutcome::SUPPORT ? null : $outcome['reason'],
                'justification' => $outcome['justification'],
                'remarks' => $outcome['remarks'],
                'recorded_by_member_id' => $chair->id,
                'confirmed_at' => $record->confirmed_at ?? now(),
            ])->save();
            $this->applyLockedOutcomeToApplication($application, $record);
            $drafts = CanonicalOutcome::query()->where('competition_id', $locked->id)->orderBy('id')->get();
            $this->alignAutomaticRejectionReasons($locked, $rows, $drafts);

            $rankedIds = Application::query()
                ->where('competition_id', $locked->id)
                ->whereNotNull('ranking_position')
                ->pluck('id')
                ->map(fn ($id) => (int) $id);
            $recordedIds = CanonicalOutcome::query()
                ->where('competition_id', $locked->id)
                ->pluck('application_id')
                ->map(fn ($id) => (int) $id);
            if ($rankedIds->isNotEmpty() && $rankedIds->diff($recordedIds)->isEmpty()) {
                $confirmed = $this->confirm($locked, $actor);
                if (! $confirmed->succeeded) {
                    throw new CanonicalOutcomeCompletionHalt((string) $confirmed->error);
                }

                return ProcessWriteResult::ok($record->id, $confirmed->warning);
            }

            return ProcessWriteResult::ok($record->id);
            });
        } catch (CanonicalOutcomeCompletionHalt $halt) {
            return ProcessWriteResult::failed($halt->getMessage());
        }
    }

    public function confirm(Competition $competition, User $actor): ProcessWriteResult
    {
        $gate = $this->stageBlockReason($competition);
        if ($gate !== null) {
            return ProcessWriteResult::failed($gate);
        }
        [, $chairReason] = $this->chair($actor, $competition);
        if ($chairReason !== null) {
            return ProcessWriteResult::failed($chairReason);
        }

        return DB::transaction(function () use ($competition, $actor) {
            $locked = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();
            if ($locked->canonical_ranking_formed_at === null) {
                return ProcessWriteResult::failed(self::RANKING_REQUIRED_MESSAGE);
            }
            $existing = CanonicalFinalRanking::query()->where('competition_id', $locked->id)->first();

            $applications = Application::query()->where('competition_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            $ranked = $applications->filter(fn (Application $application) => $application->ranking_position !== null)->values();
            CanonicalInvestmentPlan::query()->whereIn('application_id', $ranked->pluck('id'))->orderBy('id')->lockForUpdate()->get();
            $outcomes = CanonicalOutcome::query()->where('competition_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            CommissionMember::query()->where('commission_id', $locked->commission_id)->orderBy('id')->lockForUpdate()->get();

            $gate = $this->stageBlockReason($locked);
            if ($gate !== null) {
                return ProcessWriteResult::failed($gate);
            }
            [$chair, $chairReason] = $this->chair($actor, $locked);
            if ($chairReason !== null) {
                return ProcessWriteResult::failed($chairReason);
            }

            if (! $this->rankingIsIntact($ranked)) {
                return ProcessWriteResult::failed(self::RANKING_CHANGED_MESSAGE);
            }
            $rankedIds = $ranked->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($outcomes->contains(fn (CanonicalOutcome $outcome) => ! in_array((int) $outcome->application_id, $rankedIds, true))) {
                return ProcessWriteResult::failed(self::ORPHAN_OUTCOME_MESSAGE);
            }

            $rows = $this->rankedRows($locked, $ranked);
            if ($existing === null) {
                $this->alignAutomaticRejectionReasons($locked, $rows, $outcomes);
            }
            $inputs = $outcomes->mapWithKeys(fn (CanonicalOutcome $outcome) => [(int) $outcome->application_id => $this->outcomeInput($outcome)])->all();
            $budget = $this->budget($locked);
            $reason = $this->allocation->setBlockReason($budget, $rows, $inputs);
            if ($reason !== null) {
                return ProcessWriteResult::failed($reason);
            }
            if ($existing !== null) {
                return ProcessWriteResult::ok($existing->id);
            }

            $session = CommissionSession::query()
                ->where('competition_id', $locked->id)
                ->where('session_type', CommissionSession::TYPE_THIRD)
                ->where('canonical_purpose', CanonicalCommissionGovernance::PURPOSE_FINAL_DECISION)
                ->whereNotNull('completed_at')
                ->first();
            $ranking = CanonicalFinalRanking::query()->create([
                'competition_id' => $locked->id,
                'commission_id' => $locked->commission_id,
                'final_decision_session_id' => $session?->id,
                'confirmed_by_member_id' => $chair->id,
                'budget' => $budget,
                'total_approved' => $this->allocation->totalSupported($rows, $inputs),
                'confirmed_at' => now(),
            ]);

            $byApplication = $outcomes->keyBy(fn (CanonicalOutcome $outcome) => (int) $outcome->application_id);
            foreach ($rows as $row) {
                $outcome = $byApplication[$row->id()];
                $row->application->forceFill($outcome->isSupport()
                    ? ['status' => 'approved', 'approved_amount' => (string) $outcome->approved_amount, 'rejection_reason' => null]
                    : ['status' => 'rejected', 'approved_amount' => null, 'rejection_reason' => CanonicalOutcome::REASON_LABELS[$outcome->rejection_reason]]
                )->save();
            }

            foreach ($outcomes as $outcome) {
                if ($outcome->isIndividuallyLocked()) {
                    if ($outcome->final_ranking_id === null) {
                        $outcome->forceFill(['final_ranking_id' => $ranking->id])->save();
                    }

                    continue;
                }

                $outcome->forceFill([
                    'final_ranking_id' => $ranking->id,
                    'confirmed_at' => now(),
                ])->save();
            }

            return ProcessWriteResult::ok($ranking->id, $session?->compliance_warning);
        });
    }

    public function sign(Competition $competition, User $actor): ProcessWriteResult
    {
        if (! $this->governance->isCanonicalCompetition($competition)) {
            return ProcessWriteResult::failed(CanonicalCommissionGovernance::NOT_CANONICAL_MESSAGE);
        }

        $member = $this->governance->activeMemberFor($actor, $competition);
        if ($member === null) {
            return ProcessWriteResult::failed(CanonicalCommissionGovernance::NOT_MEMBER_MESSAGE);
        }
        $reason = $this->governance->memberActionBlockReason($member, $competition);
        if ($reason !== null) {
            return ProcessWriteResult::failed($reason);
        }

        try {
            return DB::transaction(function () use ($competition, $member) {
                $locked = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();
                $ranking = CanonicalFinalRanking::query()->where('competition_id', $locked->id)->lockForUpdate()->first();
                if ($ranking === null) {
                    return ProcessWriteResult::failed(self::NOT_CONFIRMED_MESSAGE);
                }
                if ($ranking->isFinal()) {
                    return ProcessWriteResult::failed(self::ALREADY_FINAL_MESSAGE);
                }
                if ((int) $member->commission_id !== (int) $ranking->commission_id) {
                    return ProcessWriteResult::failed(CanonicalCommissionGovernance::NOT_MEMBER_MESSAGE);
                }

                $signatures = CanonicalFinalRankingSignature::query()->where('final_ranking_id', $ranking->id)->orderBy('id')->lockForUpdate()->get();
                if ($signatures->contains(fn (CanonicalFinalRankingSignature $signature) => (int) $signature->canonical_seat_no === (int) $member->canonical_seat_no
                    || (int) $signature->commission_member_id === (int) $member->id)) {
                    return ProcessWriteResult::failed(self::DUPLICATE_SIGNATURE_MESSAGE);
                }

                $signature = CanonicalFinalRankingSignature::query()->create([
                    'final_ranking_id' => $ranking->id,
                    'commission_member_id' => $member->id,
                    'user_id' => $member->user_id,
                    'canonical_seat_no' => $member->canonical_seat_no,
                    'canonical_seat' => $member->canonical_seat,
                    'signer_name' => (string) ($member->name ?: $member->user?->name),
                    'signed_at' => now(),
                ]);

                $signerIds = $signatures->pluck('commission_member_id')->push($member->id);
                if ($signerIds->count() >= $this->governance->commissionConfig()->allMembersRequiredCount
                    && $this->governance->finalRankSignatureBlockReason($locked, $signerIds) === null) {
                    $ranking->forceFill(['finalized_at' => now()])->save();
                    $this->predlog->prepare($ranking->fresh());
                }

                return ProcessWriteResult::ok($signature->id);
            });
        } catch (UniqueConstraintViolationException) {
            return ProcessWriteResult::failed(self::DUPLICATE_SIGNATURE_MESSAGE);
        }
    }

    /**
     * Budget position used when a draft is validated.
     * Available amount is the support room: other recorded supports and the protected
     * claim of unresolved better ranks are already subtracted. The application's own
     * recorded support is excluded so a later correction is not counted twice.
     *
     * @return array{budget: string, supported: string, remaining: string, available: array<int, string>}
     */
    public function fundingPosition(Competition $competition): array
    {
        $budget = $this->budget($competition);
        $outcomes = CanonicalOutcome::query()->where('competition_id', $competition->id)->get();
        $supported = $this->sumSupported($outcomes);
        $rows = $this->rankedRows($competition);
        $recorded = $this->outcomeMap($outcomes);
        $available = [];
        foreach ($rows as $row) {
            $available[$row->id()] = $this->allocation->supportRoomFor($budget, $rows, $recorded, $row)['room'];
        }

        return [
            'budget' => $budget,
            'supported' => $supported,
            'remaining' => bcsub($budget, $supported, CanonicalAmountCapPolicy::SCALE),
            'available' => $available,
        ];
    }

    /**
     * Records missing čl.22 rejections for a formed, still unconfirmed ranking.
     * Existing outcome rows, scores, ranks and the formation timestamp are not changed.
     * Closed and completed competitions and an already confirmed final ranking are left untouched.
     * When every ranked application is below 30, or the missing rejections were the last gap,
     * the final ranking is confirmed. A later call does not insert another row.
     */
    public function recordAutomaticBelowThresholdRejections(Competition $competition, bool $requireConfirmedFinalRanking = true): void
    {
        if ($this->finalRankingExists($competition) || ! $this->automaticRejectionAllowed($competition)) {
            return;
        }

        $created = $this->ensureMissingBelowThresholdOutcomes($competition);
        if ($this->finalRankingExists($competition) || ! $this->automaticRejectionAllowed($competition)) {
            return;
        }

        $rows = $this->rankedRows($competition);
        $above = false;
        foreach ($rows as $row) {
            if (! $row->belowThreshold()) {
                $above = true;
            }
            if (! CanonicalOutcome::query()->where('application_id', $row->id())->exists()) {
                return;
            }
        }
        if ($rows === [] || ($created === 0 && $above)) {
            return;
        }

        $chair = $this->activeChair($competition);
        if ($chair?->user === null) {
            if ($requireConfirmedFinalRanking) {
                throw new \RuntimeException('Automatsko odbijanje ispod 30 bodova traži aktivnog predsjednika Komisije.');
            }

            return;
        }

        $confirmed = $this->confirm($competition, $chair->user);
        if (! $confirmed->succeeded && $requireConfirmedFinalRanking) {
            throw new \RuntimeException((string) $confirmed->error);
        }
    }

    /**
     * Inserts only missing below-30 outcomes. An existing row is not updated.
     */
    private function ensureMissingBelowThresholdOutcomes(Competition $competition): int
    {
        if ($this->finalRankingExists($competition) || ! $this->automaticRejectionAllowed($competition)) {
            return 0;
        }

        Application::query()
            ->where('competition_id', $competition->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        CanonicalOutcome::query()
            ->where('competition_id', $competition->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $missing = array_values(array_filter(
            $this->rankedRows($competition),
            fn (CanonicalRankedRow $row) => $row->belowThreshold(),
        ));
        if ($missing === []) {
            return 0;
        }

        $chair = null;
        $created = 0;
        foreach ($missing as $row) {
            if (CanonicalOutcome::query()->where('application_id', $row->id())->exists()) {
                continue;
            }
            if ($chair === null) {
                $chair = $this->activeChair($competition);
                if ($chair?->user === null) {
                    throw new \RuntimeException('Automatsko odbijanje ispod 30 bodova traži aktivnog predsjednika Komisije.');
                }
            }

            try {
                CanonicalOutcome::query()->create([
                    'competition_id' => $competition->id,
                    'application_id' => $row->id(),
                    'decision' => CanonicalOutcome::REJECT,
                    'approved_amount' => null,
                    'rejection_reason' => CanonicalOutcome::REASON_BELOW_30,
                    'justification' => null,
                    'remarks' => null,
                    'recorded_by_member_id' => $chair->id,
                ]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }

            $created++;
            $application = $row->application;
            if (in_array($application->status, ['submitted', 'evaluated'], true)) {
                $application->forceFill([
                    'status' => 'rejected',
                    'rejection_reason' => CanonicalOutcome::REASON_LABELS[CanonicalOutcome::REASON_BELOW_30],
                ])->save();
            }
        }

        return $created;
    }

    private function automaticRejectionAllowed(Competition $competition): bool
    {
        return $competition->canonical_ranking_formed_at !== null
            && ! in_array($competition->status, ['closed', 'completed'], true);
    }

    private function finalRankingExists(Competition $competition): bool
    {
        return CanonicalFinalRanking::query()->where('competition_id', $competition->id)->exists();
    }

    private function activeChair(Competition $competition): ?CommissionMember
    {
        $chair = CommissionMember::query()
            ->where('commission_id', $competition->commission_id)
            ->where('canonical_seat', CanonicalCommissionGovernance::ROLE_PREDSJEDNIK)
            ->where('status', 'active')
            ->whereNull('replaced_at')
            ->orderBy('id')
            ->first();
        $chair?->loadMissing('user');

        return $chair;
    }

    public function outcomesFor(Competition $competition): Collection
    {
        return CanonicalOutcome::query()
            ->where('competition_id', $competition->id)
            ->with('recordedBy')
            ->get()
            ->keyBy(fn (CanonicalOutcome $outcome) => (int) $outcome->application_id);
    }

    public function finalRankingFor(Competition $competition): ?CanonicalFinalRanking
    {
        return CanonicalFinalRanking::query()->where('competition_id', $competition->id)->with('signatures')->first();
    }

    /**
     * @param  iterable<CanonicalOutcome>  $outcomes
     * @return array<int, array{decision: string, amount: ?string, amount_raw: null, reason: ?string, justification: ?string}>
     */
    private function outcomeMap(iterable $outcomes): array
    {
        $mapped = [];
        foreach ($outcomes as $outcome) {
            $mapped[(int) $outcome->application_id] = $this->outcomeInput($outcome);
        }

        return $mapped;
    }

    /**
     * Rewrites only the derived rejection code of an unconfirmed conclusion when the facts changed.
     * A saved Commission rejection stays a Commission rejection when later awards make the
     * remaining funds look scarce. Scores, ranks, amounts, justifications and below-30 rows stay as they are.
     *
     * @param  list<CanonicalRankedRow>  $rows
     * @param  Collection<int, CanonicalOutcome>  $outcomes
     */
    private function alignAutomaticRejectionReasons(Competition $competition, array $rows, Collection $outcomes): void
    {
        $inputs = $this->outcomeMap($outcomes);
        $budget = $this->budget($competition);
        foreach ($rows as $row) {
            if ($row->belowThreshold()) {
                continue;
            }
            $current = $outcomes->first(fn (CanonicalOutcome $outcome) => (int) $outcome->application_id === $row->id());
            if ($current === null || $current->isSupport() || $current->confirmed_at !== null) {
                continue;
            }
            $derived = $this->allocation->automaticRejectionReason($row, $rows, $inputs, $budget);
            if ($current->rejection_reason === $derived) {
                continue;
            }
            if (
                $current->rejection_reason === CanonicalOutcome::REASON_COMMISSION_REJECTED
                && in_array($derived, [
                    CanonicalOutcome::REASON_INSUFFICIENT_FUNDS,
                    CanonicalOutcome::REASON_TIE_BOUNDARY_NOT_SELECTED,
                ], true)
            ) {
                continue;
            }
            $current->forceFill(['rejection_reason' => $derived])->save();
            $inputs[$row->id()]['reason'] = $derived;
        }
    }

    /**
     * Applicant-visible status is written in the same transaction as the locked conclusion.
     * The amount lives on the application for display. Budget checks keep using the outcome row.
     */
    private function applyLockedOutcomeToApplication(Application $application, CanonicalOutcome $outcome): void
    {
        $application->forceFill($outcome->isSupport()
            ? [
                'status' => 'approved',
                'approved_amount' => (string) $outcome->approved_amount,
                'rejection_reason' => null,
            ]
            : [
                'status' => 'rejected',
                'approved_amount' => null,
                'rejection_reason' => CanonicalOutcome::REASON_LABELS[$outcome->rejection_reason],
            ]
        )->save();
    }

    /**
     * @return array{decision: string, amount: ?string, amount_raw: null, reason: ?string, justification: ?string}
     */
    private function outcomeInput(CanonicalOutcome $outcome): array
    {
        return [
            'decision' => $outcome->decision,
            'amount' => $outcome->approved_amount === null ? null : (string) $outcome->approved_amount,
            'amount_raw' => null,
            'reason' => $outcome->rejection_reason,
            'justification' => $outcome->justification,
        ];
    }

    /**
     * @param  Collection<int, Application>  $ranked
     */
    private function rankingIsIntact(Collection $ranked): bool
    {
        if ($ranked->isEmpty()) {
            return false;
        }

        $full = [];
        foreach ($ranked as $application) {
            $aggregate = $this->scoring->aggregateCanonicalApplication($application);
            if ($aggregate === null
                || $application->final_score_calc === null
                || bccomp((string) $application->final_score_calc, $aggregate['final_score_full'], CompetitionRanking::SCALE) !== 0
                || bccomp((string) $application->final_score, $aggregate['final_score_display'], 2) !== 0) {
                return false;
            }
            $full[(int) $application->id] = $aggregate['final_score_full'];
        }

        $positions = CompetitionRanking::positions($full);
        foreach ($ranked as $application) {
            if ((int) $application->ranking_position !== (int) $positions[(int) $application->id]) {
                return false;
            }
        }

        return true;
    }

    private function stageBlockReason(Competition $competition): ?string
    {
        if (! $this->governance->isCanonicalCompetition($competition)) {
            return CanonicalCommissionGovernance::NOT_CANONICAL_MESSAGE;
        }
        if (! $this->governance->canonicalRankingFormed($competition)) {
            return self::RANKING_REQUIRED_MESSAGE;
        }

        return null;
    }

    /**
     * @return array{0: ?CommissionMember, 1: ?string}
     */
    private function chair(User $actor, Competition $competition): array
    {
        $member = $this->governance->activeMemberFor($actor, $competition);
        if ($member === null || $member->canonical_seat !== CanonicalCommissionGovernance::ROLE_PREDSJEDNIK) {
            return [null, self::CHAIR_ONLY_MESSAGE];
        }

        $reason = $this->governance->memberActionBlockReason($member, $competition);

        return [$reason === null ? $member : null, $reason];
    }

    private function finalDecisionSession(Competition $competition): CommissionSession
    {
        return CommissionSession::query()
            ->where('competition_id', $competition->id)
            ->where('session_type', CommissionSession::TYPE_THIRD)
            ->where('canonical_purpose', CanonicalCommissionGovernance::PURPOSE_FINAL_DECISION)
            ->whereNotNull('completed_at')
            ->firstOrFail();
    }

    private function budget(Competition $competition): string
    {
        return bcadd((string) ($competition->budget ?? '0'), '0', CanonicalAmountCapPolicy::SCALE);
    }

    /**
     * @param  iterable<CanonicalOutcome>  $outcomes
     */
    private function sumSupported(iterable $outcomes, ?int $exceptApplicationId = null): string
    {
        $total = '0.00';
        foreach ($outcomes as $outcome) {
            if (! $outcome->isSupport()) {
                continue;
            }
            if ($exceptApplicationId !== null && (int) $outcome->application_id === $exceptApplicationId) {
                continue;
            }
            $total = bcadd($total, (string) $outcome->approved_amount, CanonicalAmountCapPolicy::SCALE);
        }

        return $total;
    }
}

final class CanonicalOutcomeCompletionHalt extends \RuntimeException
{
}
