<?php

namespace App\Services\Competitions\Outcome;

use App\Models\CanonicalTieResolution;
use App\Models\CanonicalTieVote;
use App\Models\CommissionMember;
use App\Models\Competition;
use App\Models\User;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance;
use App\Services\Competitions\ProcessWriteResult;

/**
 * Legacy MMSP electronic voting. New proposals and votes are disabled: the Commission decides
 * outside the platform and the chair records individual conclusions. Existing records remain intact.
 */
final class CanonicalTieResolutionService
{
    public const VOTING_RETIRED_MESSAGE = 'Elektronsko glasanje za MMSP je ukinuto. Predsjednik evidentira zaključke Komisije na rang-listi.';

    public const CHAIR_ONLY_MESSAGE = 'Odluku o jednakom rangu predlaže predsjednik kanonske Komisije.';

    public const TIED_SET_INVALID_MESSAGE = 'Skup prijava mora sadržati najmanje dvije prijave istog ranga sa konačnom ocjenom od najmanje 30 bodova.';

    public const SELECTION_INVALID_MESSAGE = 'Izbor mora sadržati najmanje jednu, ali ne sve prijave iz skupa istog ranga.';

    public const PENDING_EXISTS_MESSAGE = 'Za ovaj rang već postoji prijedlog o kojem se glasa.';

    public const ADOPTED_EXISTS_MESSAGE = 'Za ovaj skup prijava istog ranga odluka je već usvojena.';

    public const NOT_PROPOSED_MESSAGE = 'Glasanje nije otvoreno: odluka je već donesena.';

    public const DUPLICATE_VOTE_MESSAGE = 'Ovo mjesto Komisije je već glasalo.';

    public const INVALID_VOTES_MESSAGE = 'Odluka o jednakom rangu mora imati glasove sva 3 važeća mjesta Komisije i većinu (2–1 ili 3–0).';

    public function __construct(
        private readonly CanonicalCommissionGovernance $governance,
    ) {
    }

    /**
     * @param  list<int>  $tiedApplicationIds
     * @param  list<int>  $selectedApplicationIds
     */
    public function propose(Competition $competition, User $actor, int $sharedRank, array $tiedApplicationIds, array $selectedApplicationIds): ProcessWriteResult
    {
        return ProcessWriteResult::failed(self::VOTING_RETIRED_MESSAGE);
    }

    public function vote(CanonicalTieResolution $resolution, User $actor, bool $inFavour): ProcessWriteResult
    {
        return ProcessWriteResult::failed(self::VOTING_RETIRED_MESSAGE);
    }

    /**
     * Confirmation-time re-check of an adopted resolution: exactly 3 votes from 3 distinct seats
     * of currently valid members of this Commission, with a 2–1 or 3–0 majority.
     */
    public function adoptedResolutionBlockReason(CanonicalTieResolution $resolution, Competition $competition): ?string
    {
        if ($resolution->status !== CanonicalTieResolution::ADOPTED) {
            return self::INVALID_VOTES_MESSAGE;
        }

        $votes = CanonicalTieVote::query()->where('tie_resolution_id', $resolution->id)->get();
        $quorum = $this->governance->commissionConfig()->allMembersRequiredCount;
        if ($votes->count() !== $quorum || $votes->pluck('canonical_seat_no')->unique()->count() !== $quorum) {
            return self::INVALID_VOTES_MESSAGE;
        }

        $membersMatch = CommissionMember::query()
            ->whereIn('id', $votes->pluck('commission_member_id'))
            ->get()
            ->every(fn (CommissionMember $member) => $votes->firstWhere('commission_member_id', $member->id)?->canonical_seat_no === (int) $member->canonical_seat_no);
        if (! $membersMatch || $this->governance->finalRankSignatureBlockReason($competition, $votes->pluck('commission_member_id')) !== null) {
            return self::INVALID_VOTES_MESSAGE;
        }

        return $votes->where('in_favour', true)->count() * 2 > $quorum ? null : self::INVALID_VOTES_MESSAGE;
    }

}
