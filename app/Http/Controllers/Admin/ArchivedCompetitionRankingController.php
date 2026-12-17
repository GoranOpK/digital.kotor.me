<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalOutcome;
use App\Models\Competition;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Services\Competitions\YouthDecisionApplicantIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Read-only administrative archive of a saved youth or MMSP ranking.
 * Selects stored rows only. It does not form a ranking, recompute scores,
 * lock rows, or save any model.
 */
class ArchivedCompetitionRankingController extends Controller
{
    public const MISSING_RANKING_MESSAGE = 'Sačuvana rang-lista nije dostupna.';

    public const PARTIAL_RANKING_MESSAGE = 'Prikazani su samo već sačuvani podaci. Ovo nije potvrđena konačna rang-lista.';

    public const ARCHIVE_FORBIDDEN_MESSAGE = 'Arhivska rang-lista je dostupna administratoru.';

    public const ARCHIVE_STATUS_MESSAGE = 'Arhivska rang-lista je dostupna samo za zatvoren ili završen konkurs.';

    public const YOUTH_TYPE_MESSAGE = 'Ova arhivska rang-lista je samo za omladinski konkurs.';

    public const MMSP_TYPE_MESSAGE = 'Ova arhivska rang-lista je samo za MMSP konkurs.';

    public function youth(Competition $competition): View
    {
        $canPrint = $this->authorizeArchive($competition, 'youth');
        $applications = $this->storedApplications($competition, false);
        $ranked = $applications->filter(fn (Application $application) => $application->ranking_position !== null)->values();
        $confirmed = $competition->youth_allocation_list_confirmed_at !== null;

        return view('admin.competitions.youth-ranking-archive', [
            'competition' => $competition,
            'applications' => $applications,
            'hasSavedRanking' => $ranked->isNotEmpty(),
            'confirmed' => $confirmed && $ranked->isNotEmpty(),
            'canPrint' => $canPrint && $ranked->isNotEmpty(),
            'signatories' => $confirmed && $ranked->isNotEmpty() ? $this->signatories($competition) : collect(),
            'participantName' => fn (Application $application): string => app(YouthDecisionApplicantIdentity::class)->display($application),
        ]);
    }

    public function mmsp(Competition $competition): View
    {
        $canPrint = $this->authorizeArchive($competition, 'mmsp');
        $applications = $this->storedApplications($competition, true);
        $ranked = $applications->filter(fn (Application $application) => $application->ranking_position !== null)->values();
        $finalRanking = CanonicalFinalRanking::query()
            ->where('competition_id', $competition->id)
            ->first();
        $confirmed = $finalRanking !== null && $ranked->isNotEmpty();

        return view('admin.competitions.mmsp-ranking-archive', [
            'competition' => $competition,
            'applications' => $applications,
            'outcomes' => CanonicalOutcome::query()
                ->where('competition_id', $competition->id)
                ->with('recordedBy')
                ->get()
                ->keyBy(fn (CanonicalOutcome $outcome) => (int) $outcome->application_id),
            'hasSavedRanking' => $ranked->isNotEmpty(),
            'confirmed' => $confirmed,
            'canPrint' => $canPrint && $confirmed,
            'signatories' => $confirmed ? $this->signatories($competition) : collect(),
        ]);
    }

    private function authorizeArchive(Competition $competition, string $kind): bool
    {
        $role = auth()->user()?->role?->name;
        $isArchiveAdmin = in_array($role, ['admin', 'superadmin'], true);
        $isCompetitionAdmin = $role === 'konkurs_admin';
        if (! $isArchiveAdmin && ! $isCompetitionAdmin) {
            abort(403, self::ARCHIVE_FORBIDDEN_MESSAGE);
        }
        if (! in_array($competition->status, ['closed', 'completed'], true)) {
            abort(403, self::ARCHIVE_STATUS_MESSAGE);
        }
        if ($kind === 'youth' && ! $competition->isOmladinskoProfile()) {
            abort(403, self::YOUTH_TYPE_MESSAGE);
        }
        if ($kind === 'mmsp' && $competition->type !== CompetitionProfileResolver::TYPE_CANONICAL) {
            abort(403, self::MMSP_TYPE_MESSAGE);
        }

        return $isArchiveAdmin;
    }

    /**
     * @return Collection<int, Application>
     */
    private function storedApplications(Competition $competition, bool $canonical): Collection
    {
        $outcomeApplicationIds = $canonical
            ? CanonicalOutcome::query()->where('competition_id', $competition->id)->pluck('application_id')
            : collect();
        $query = Application::query()
            ->where('competition_id', $competition->id)
            ->where(function ($stored) use ($outcomeApplicationIds) {
                $stored->whereNotNull('ranking_position')
                    ->orWhereNotNull('final_score')
                    ->orWhereNotNull('commission_decision');
                if ($outcomeApplicationIds->isNotEmpty()) {
                    $stored->orWhereIn('id', $outcomeApplicationIds->all());
                }
            })
            ->orderByRaw('ranking_position IS NULL')
            ->orderBy('ranking_position')
            ->orderBy('id');

        if ($canonical) {
            $query->with(['canonicalApplicantForm', 'canonicalInvestmentPlan', 'user']);
        }

        return $query->get();
    }

    /**
     * @return Collection<int, \App\Models\CommissionMember>
     */
    private function signatories(Competition $competition): Collection
    {
        $competition->loadMissing('commission');
        if ($competition->commission === null) {
            return collect();
        }

        return $competition->commission->members()
            ->where('status', 'active')
            ->orderByRaw("CASE WHEN position = 'predsjednik' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
    }
}
