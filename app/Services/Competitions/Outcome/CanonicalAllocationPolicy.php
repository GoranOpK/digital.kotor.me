<?php

namespace App\Services\Competitions\Outcome;

use App\Models\CanonicalOutcome;
use App\Services\CanonicalIndividualScoringService;
use App\Support\CompetitionRanking;

/**
 * Canonical MMSP outcome rules over the frozen preliminary ranking (čl.19, čl.22).
 *
 * - final_score_calc < 30 is never supported (30.0000000000 is eligible); rank and score are untouched.
 * - Supported amount: > 0, ≤ čl.19 legal maximum, Σ supported ≤ Poziv budget.
 * - One supported application per normalized PIB; the other stays ranked with duplicate_beneficiary_support.
 * - Funding follows the frozen rank. Unresolved applications of a strictly better rank keep their
 *   claim, up to the requested subsidy and the čl.19 maximum. The same rank reserves nothing.
 * - The chair chooses support or rejection and enters the amount. Rejection codes are derived from
 *   established facts. A rejection, and an amount below the requested subsidy, require a justification.
 *   Equal rank and scarce funds do not add another justification. Ranks are never renumbered.
 *
 * Contenders are ranked applications with calc ≥ 30 that are not rejected by the Commission or as a
 * duplicate beneficiary. Neither the application id nor business_stage is a funding criterion: the
 * canonical Odluka defines no business stage and no stage priority (PO decision).
 */
final class CanonicalAllocationPolicy
{
    public const DECISION_INVALID_MESSAGE = 'Ishod mora biti "podržava" ili "odbija".';

    public const REASON_INVALID_MESSAGE = 'Razlog odbijanja nije dozvoljen.';

    public const REJECT_AMOUNT_MESSAGE = 'Odbijena prijava ne može imati iznos podrške.';

    public const BELOW_30_SUPPORT_MESSAGE = 'Prijava sa konačnom ocjenom ispod 30 bodova ne može biti podržana (čl.22).';

    public const BELOW_30_REASON_REQUIRED_MESSAGE = 'Prijava sa konačnom ocjenom ispod 30 bodova odbija se uz razlog "ispod 30 bodova".';

    public const BELOW_30_REASON_INVALID_MESSAGE = 'Razlog "ispod 30 bodova" važi samo za konačnu ocjenu ispod 30.';

    public const JUSTIFICATION_REQUIRED_MESSAGE = 'Odbijanje odlukom Komisije zahtijeva detaljno obrazloženje.';

    public const PIB_MISSING_MESSAGE = 'PIB podnosioca se ne može utvrditi. Podrška nije dozvoljena.';

    public const BUDGET_EXCEEDED_MESSAGE = 'Ukupan iznos podrške prelazi raspoloživi budžet Poziva.';

    public const NO_RANKED_MESSAGE = 'Rang lista nema prijava za utvrđivanje ishoda.';

    public const INCOMPLETE_MESSAGE = 'Svaka rangirana prijava mora imati kompletan ishod prije konačne potvrde.';

    public const DUPLICATE_SUPPORT_MESSAGE = 'Isti podnosilac (PIB) može biti podržan najviše po jednoj prijavi (čl.19).';

    public const DUPLICATE_REASON_INVALID_MESSAGE = 'Razlog "isti podnosilac podržan" važi samo kada je podržana druga prijava istog PIB-a.';

    public const DUPLICATE_REASON_REQUIRED_MESSAGE = 'Druga prijava istog PIB-a je podržana. Ova prijava se odbija uz razlog "isti podnosilac podržan" ili odlukom Komisije.';

    public const RANK_SKIPPED_MESSAGE = 'Redoslijed finansiranja prati rang listu: prijava lošijeg ranga ne može biti podržana dok bolje rangirana prijava ostaje nefinansirana.';

    public const INSUFFICIENT_FUNDS_INVALID_MESSAGE = 'Razlog "nedovoljno sredstava" nije opravdan: preostala sredstva pokrivaju manji iznos od tražene subvencije i zakonskog maksimuma.';

    public const TIE_REASON_REQUIRED_MESSAGE = 'Nepodržana prijava sa jednakim rangom na granici sredstava odbija se uz razlog "nije izabrano pri jednakom rangu".';

    public const TIE_REASON_INVALID_MESSAGE = 'Razlog "nije izabrano pri jednakom rangu" važi samo kada je podržana druga prijava istog ranga, a sredstva ne pokrivaju cijelu grupu.';

    public const REJECT_JUSTIFICATION_REQUIRED_MESSAGE = 'Za zaključak Odbija obrazloženje je obavezno.';

    public const REDUCED_AMOUNT_JUSTIFICATION_REQUIRED_MESSAGE = 'Kada je odobreni iznos manji od tražene subvencije, obrazloženje je obavezno.';

    public const AMOUNT_EXCEEDS_REQUESTED_MESSAGE = 'Odobreni iznos ne može biti veći od tražene subvencije.';

    public const REQUESTED_AMOUNT_MISSING_MESSAGE = 'Tražena subvencija se ne može utvrditi iz zaključanog Obrasca P2.';

    public const BETTER_RANK_BASIS_MISSING_MESSAGE = 'Podrška lošijeg ranga nije dozvoljena dok se za neriješenu prijavu boljeg ranga ne mogu utvrditi tražena subvencija i zakonski maksimum.';

    public const BETTER_SAME_PIB_UNRESOLVED_MESSAGE = 'Prijava lošijeg ranga istog PIB-a ne može biti podržana dok prijava boljeg ranga istog podnosioca nema zaključak.';

    public const DUPLICATE_PIB_AUTOMATIC_NOTE = 'Druga prijava istog PIB-a je već podržana. Podrška ove prijave nije dozvoljena; šifra odbijanja utvrđuje se automatski.';

    public function __construct(
        private readonly CanonicalAmountCapPolicy $caps,
    ) {
    }

    public static function belowThreshold(string $calc): bool
    {
        return bccomp($calc, CanonicalIndividualScoringService::CANONICAL_SUPPORT_THRESHOLD, CompetitionRanking::SCALE) < 0;
    }

    /**
     * Normalizes a raw outcome input into the canonical shape. Unknown values stay as-is so validation rejects them.
     *
     * @param  array<string, mixed>  $input
     * @return array{decision: mixed, amount: ?string, amount_raw: mixed, reason: ?string, justification: ?string, remarks: ?string}
     */
    public function normalizeOutcome(array $input): array
    {
        $text = fn (mixed $value) => is_string($value) && trim($value) !== '' ? trim($value) : null;
        $rawAmount = $input['amount'] ?? null;
        $decision = $input['decision'] ?? null;

        return [
            'decision' => $decision,
            'amount' => $this->caps->normalizeAmount($rawAmount),
            'amount_raw' => is_string($rawAmount) ? (trim($rawAmount) === '' ? null : $rawAmount) : $rawAmount,
            'reason' => null,
            'justification' => $text($input['justification'] ?? null),
            'remarks' => $text($input['remarks'] ?? null),
        ];
    }

    /**
     * Row-level validation (draft and confirmation).
     *
     * @param  array{decision: mixed, amount: ?string, amount_raw?: mixed, reason: ?string, justification: ?string}  $outcome
     */
    public function rowBlockReason(CanonicalRankedRow $row, array $outcome, ?string $remainingBudget = null): ?string
    {
        $decision = $outcome['decision'];
        if ($decision === CanonicalOutcome::SUPPORT) {
            if ($row->belowThreshold()) {
                return self::BELOW_30_SUPPORT_MESSAGE;
            }
            if ($row->pib === null) {
                return self::PIB_MISSING_MESSAGE;
            }

            $amountReason = $this->caps->supportedAmountBlockReason($outcome['amount'], $row->legalMaximum, $remainingBudget);
            if ($amountReason !== null) {
                return $amountReason;
            }
            if ($row->requestedSubsidy === null) {
                return self::REQUESTED_AMOUNT_MISSING_MESSAGE;
            }
            if (bccomp((string) $outcome['amount'], $row->requestedSubsidy, CanonicalAmountCapPolicy::SCALE) > 0) {
                return self::AMOUNT_EXCEEDS_REQUESTED_MESSAGE;
            }
            if (bccomp((string) $outcome['amount'], $row->requestedSubsidy, CanonicalAmountCapPolicy::SCALE) < 0 && $outcome['justification'] === null) {
                return self::REDUCED_AMOUNT_JUSTIFICATION_REQUIRED_MESSAGE;
            }

            return null;
        }

        if ($decision !== CanonicalOutcome::REJECT) {
            return self::DECISION_INVALID_MESSAGE;
        }

        $reason = $outcome['reason'];
        if (! in_array($reason, CanonicalOutcome::reasons(), true)) {
            return self::REASON_INVALID_MESSAGE;
        }
        if (($outcome['amount_raw'] ?? null) !== null || $outcome['amount'] !== null) {
            return self::REJECT_AMOUNT_MESSAGE;
        }
        if ($row->belowThreshold()) {
            return $reason === CanonicalOutcome::REASON_BELOW_30 ? null : self::BELOW_30_REASON_REQUIRED_MESSAGE;
        }
        if ($outcome['justification'] === null) {
            return self::REJECT_JUSTIFICATION_REQUIRED_MESSAGE;
        }

        return match ($reason) {
            CanonicalOutcome::REASON_BELOW_30 => self::BELOW_30_REASON_INVALID_MESSAGE,
            CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT => $row->pib === null ? self::PIB_MISSING_MESSAGE : null,
            CanonicalOutcome::REASON_INSUFFICIENT_FUNDS, CanonicalOutcome::REASON_TIE_BOUNDARY_NOT_SELECTED => $row->legalMaximum === null ? CanonicalAmountCapPolicy::BASIS_MISSING_MESSAGE : null,
            default => null,
        };
    }

    /**
     * Rejection code for one application at or above 30. The posted code is ignored.
     * Only a supported sibling PIB, a supported application of the same rank with too little
     * money left for the lesser of the requested subsidy and the legal maximum, or too little
     * money left with no such sibling, selects a statutory code. Every other rejection stays
     * a Commission decision.
     *
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed, amount: ?string, reason?: ?string, justification?: ?string}>  $outcomes
     */
    public function automaticRejectionReason(CanonicalRankedRow $row, array $rows, array $outcomes, string $budget): string
    {
        if ($row->belowThreshold()) {
            return CanonicalOutcome::REASON_BELOW_30;
        }
        if ($this->duplicateSupportBlockReason($row, $rows, $outcomes) !== null) {
            return CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT;
        }
        $claim = $this->protectedClaim($row);
        if ($claim === null) {
            return CanonicalOutcome::REASON_COMMISSION_REJECTED;
        }

        $remaining = bcsub(
            bcadd($budget, '0', CanonicalAmountCapPolicy::SCALE),
            $this->totalSupported($rows, $this->withoutApplication($outcomes, $row->id())),
            CanonicalAmountCapPolicy::SCALE,
        );
        $sameRankSupported = false;
        foreach ($rows as $other) {
            if ($other->id() === $row->id() || $other->rank !== $row->rank) {
                continue;
            }
            $otherOutcome = $outcomes[$other->id()] ?? null;
            if ($otherOutcome !== null && $this->isSupported($otherOutcome)) {
                $sameRankSupported = true;
                break;
            }
        }

        if (bccomp($remaining, $claim, CanonicalAmountCapPolicy::SCALE) < 0) {
            return $sameRankSupported
                ? CanonicalOutcome::REASON_TIE_BOUNDARY_NOT_SELECTED
                : CanonicalOutcome::REASON_INSUFFICIENT_FUNDS;
        }

        return CanonicalOutcome::REASON_COMMISSION_REJECTED;
    }

    /**
     * Money still available for a new support: budget, minus other recorded supports, minus the
     * protected claim of every unresolved application of a strictly better rank.
     * Applications of the same rank do not reserve funds from each other.
     * One PIB is reserved once, at its best unresolved rank, for the larger claim when that rank is shared.
     *
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed, amount: ?string}>  $outcomes
     * @return array{room: string, block: ?string}
     */
    public function supportRoomFor(string $budget, array $rows, array $outcomes, CanonicalRankedRow $candidate): array
    {
        $budget = bcadd($budget, '0', CanonicalAmountCapPolicy::SCALE);
        $used = $this->totalSupported($rows, $this->withoutApplication($outcomes, $candidate->id()));
        [$reserved, $block] = $this->reservedForBetterRanks($rows, $outcomes, $candidate);
        if ($block !== null) {
            return ['room' => '0.00', 'block' => $block];
        }

        $room = bcsub(bcsub($budget, $used, CanonicalAmountCapPolicy::SCALE), $reserved, CanonicalAmountCapPolicy::SCALE);
        if (bccomp($room, '0.00', CanonicalAmountCapPolicy::SCALE) < 0) {
            $room = '0.00';
        }

        return ['room' => $room, 'block' => null];
    }

    /**
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed, amount: ?string}>  $outcomes
     */
    public function duplicateSupportBlockReason(CanonicalRankedRow $row, array $rows, array $outcomes): ?string
    {
        if ($row->pib === null) {
            return null;
        }

        foreach ($rows as $other) {
            if ($other->id() === $row->id() || $other->pib !== $row->pib) {
                continue;
            }
            $outcome = $outcomes[$other->id()] ?? null;
            if ($outcome !== null && $this->isSupported($outcome)) {
                return self::DUPLICATE_SUPPORT_MESSAGE;
            }
        }

        return null;
    }

    /**
     * A strictly better application of the same PIB that still has no conclusion keeps the single
     * support slot. The same rank does not block either application.
     *
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed}>  $outcomes
     */
    public function betterUnresolvedSamePibBlockReason(CanonicalRankedRow $candidate, array $rows, array $outcomes): ?string
    {
        if ($candidate->pib === null) {
            return null;
        }

        foreach ($rows as $other) {
            if ($other->id() === $candidate->id() || $other->pib !== $candidate->pib || $other->rank >= $candidate->rank || $other->belowThreshold()) {
                continue;
            }
            if (! isset($outcomes[$other->id()])) {
                return self::BETTER_SAME_PIB_UNRESOLVED_MESSAGE;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{decision: mixed, amount: ?string}>  $outcomes
     * @return array<int, array{decision: mixed, amount: ?string}>
     */
    private function withoutApplication(array $outcomes, int $applicationId): array
    {
        unset($outcomes[$applicationId]);

        return $outcomes;
    }

    /**
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed, amount: ?string}>  $outcomes
     * @return array{0: string, 1: ?string}
     */
    private function reservedForBetterRanks(array $rows, array $outcomes, CanonicalRankedRow $candidate): array
    {
        $supportedPibs = [];
        foreach ($rows as $row) {
            if ($row->id() === $candidate->id() || $row->pib === null) {
                continue;
            }
            $outcome = $outcomes[$row->id()] ?? null;
            if ($outcome !== null && $this->isSupported($outcome)) {
                $supportedPibs[$row->pib] = true;
            }
        }

        $pending = [];
        foreach ($rows as $other) {
            if ($other->id() === $candidate->id() || $other->rank >= $candidate->rank || $other->belowThreshold() || $other->pib === null) {
                continue;
            }
            if (isset($outcomes[$other->id()]) || isset($supportedPibs[$other->pib])) {
                continue;
            }
            $pending[$other->pib][] = $other;
        }

        $reserved = '0.00';
        foreach ($pending as $group) {
            $bestRank = min(array_map(fn (CanonicalRankedRow $row) => $row->rank, $group));
            $claim = null;
            foreach ($group as $row) {
                if ($row->rank !== $bestRank) {
                    continue;
                }
                $rowClaim = $this->protectedClaim($row);
                if ($rowClaim === null) {
                    return ['0.00', self::BETTER_RANK_BASIS_MISSING_MESSAGE];
                }
                if ($claim === null || bccomp($rowClaim, $claim, CanonicalAmountCapPolicy::SCALE) > 0) {
                    $claim = $rowClaim;
                }
            }
            $reserved = bcadd($reserved, $claim ?? '0.00', CanonicalAmountCapPolicy::SCALE);
        }

        return [$reserved, null];
    }

    private function protectedClaim(CanonicalRankedRow $row): ?string
    {
        if ($row->legalMaximum === null || $row->requestedSubsidy === null) {
            return null;
        }

        return bccomp($row->requestedSubsidy, $row->legalMaximum, CanonicalAmountCapPolicy::SCALE) <= 0
            ? $row->requestedSubsidy
            : $row->legalMaximum;
    }

    /**
     * Complete-set validation for atomic final confirmation.
     * Equal rank does not add a justification beyond a rejection or a reduced amount.
     *
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed, amount: ?string, reason: ?string, justification: ?string}>  $outcomes  application id => outcome
     */
    public function setBlockReason(string $budget, array $rows, array $outcomes): ?string
    {
        if ($rows === []) {
            return self::NO_RANKED_MESSAGE;
        }

        foreach ($rows as $row) {
            if (! isset($outcomes[$row->id()])) {
                return self::INCOMPLETE_MESSAGE.' (prijava #'.$row->id().')';
            }
        }

        foreach ($rows as $row) {
            $reason = $this->rowBlockReason($row, $outcomes[$row->id()]);
            if ($reason !== null) {
                return $reason.' (prijava #'.$row->id().')';
            }
        }

        $total = $this->totalSupported($rows, $outcomes);
        if (bccomp($total, $budget, CanonicalAmountCapPolicy::SCALE) > 0) {
            return self::BUDGET_EXCEEDED_MESSAGE;
        }
        $remaining = bcsub($budget, $total, CanonicalAmountCapPolicy::SCALE);

        $supportedByPib = [];
        foreach ($rows as $row) {
            if ($this->isSupported($outcomes[$row->id()])) {
                if (isset($supportedByPib[$row->pib])) {
                    return self::DUPLICATE_SUPPORT_MESSAGE;
                }
                $supportedByPib[$row->pib] = $row->id();
            }
        }

        foreach ($rows as $row) {
            $outcome = $outcomes[$row->id()];
            if ($this->isSupported($outcome) || $row->belowThreshold()) {
                continue;
            }
            $otherSupported = $row->pib !== null && isset($supportedByPib[$row->pib]) && $supportedByPib[$row->pib] !== $row->id();
            if ($outcome['reason'] === CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT && ! $otherSupported) {
                return self::DUPLICATE_REASON_INVALID_MESSAGE.' (prijava #'.$row->id().')';
            }
            if ($otherSupported && ! in_array($outcome['reason'], [CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT, CanonicalOutcome::REASON_COMMISSION_REJECTED], true)) {
                return self::DUPLICATE_REASON_REQUIRED_MESSAGE.' (prijava #'.$row->id().')';
            }
        }

        $contenders = array_values(array_filter($rows, fn (CanonicalRankedRow $row) => $this->isContender($row, $outcomes[$row->id()])));

        foreach ($contenders as $unfunded) {
            if ($this->isSupported($outcomes[$unfunded->id()])) {
                continue;
            }
            foreach ($contenders as $funded) {
                if ($funded->rank > $unfunded->rank && $this->isSupported($outcomes[$funded->id()])) {
                    return self::RANK_SKIPPED_MESSAGE.' (prijava #'.$funded->id().')';
                }
            }
        }

        $groups = [];
        foreach ($contenders as $row) {
            $groups[$row->rank][] = $row;
        }
        ksort($groups);

        foreach ($groups as $members) {
            $reason = $this->groupBlockReason($members, $outcomes, $remaining);
            if ($reason !== null) {
                return $reason;
            }
        }

        return null;
    }

    /**
     * @param  list<CanonicalRankedRow>  $rows
     * @param  array<int, array{decision: mixed, amount: ?string}>  $outcomes
     */
    public function totalSupported(array $rows, array $outcomes): string
    {
        $total = '0.00';
        foreach ($rows as $row) {
            $outcome = $outcomes[$row->id()] ?? null;
            if ($outcome !== null && $this->isSupported($outcome) && $outcome['amount'] !== null) {
                $total = bcadd($total, $outcome['amount'], CanonicalAmountCapPolicy::SCALE);
            }
        }

        return $total;
    }

    /**
     * @param  list<CanonicalRankedRow>  $members
     * @param  array<int, array{decision: mixed, amount: ?string, reason: ?string, justification: ?string}>  $outcomes
     */
    private function groupBlockReason(array $members, array $outcomes, string $remaining): ?string
    {
        $supported = array_values(array_filter($members, fn (CanonicalRankedRow $row) => $this->isSupported($outcomes[$row->id()])));
        $unsupported = array_values(array_filter($members, fn (CanonicalRankedRow $row) => ! $this->isSupported($outcomes[$row->id()])));

        foreach ($unsupported as $row) {
            $reason = $outcomes[$row->id()]['reason'];
            $expected = $supported === [] ? CanonicalOutcome::REASON_INSUFFICIENT_FUNDS : CanonicalOutcome::REASON_TIE_BOUNDARY_NOT_SELECTED;
            if ($reason !== $expected) {
                return ($supported === [] ? self::TIE_REASON_INVALID_MESSAGE : self::TIE_REASON_REQUIRED_MESSAGE).' (prijava #'.$row->id().')';
            }
            $claim = $this->protectedClaim($row);
            if ($claim !== null && bccomp($remaining, $claim, CanonicalAmountCapPolicy::SCALE) >= 0) {
                return ($supported === [] ? self::INSUFFICIENT_FUNDS_INVALID_MESSAGE : self::TIE_REASON_INVALID_MESSAGE).' (prijava #'.$row->id().')';
            }
        }

        return null;
    }

    /**
     * @param  array{decision: mixed}  $outcome
     */
    private function isSupported(array $outcome): bool
    {
        return $outcome['decision'] === CanonicalOutcome::SUPPORT;
    }

    /**
     * @param  array{decision: mixed, reason: ?string}  $outcome
     */
    private function isContender(CanonicalRankedRow $row, array $outcome): bool
    {
        if ($row->belowThreshold()) {
            return false;
        }

        return $this->isSupported($outcome) || ! in_array($outcome['reason'], [
            CanonicalOutcome::REASON_COMMISSION_REJECTED,
            CanonicalOutcome::REASON_DUPLICATE_BENEFICIARY_SUPPORT,
        ], true);
    }
}
