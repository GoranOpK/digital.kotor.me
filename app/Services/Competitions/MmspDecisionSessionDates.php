<?php

namespace App\Services\Competitions;

use App\Models\Application;
use App\Models\ApplicationCompletenessAssessment;
use App\Models\CanonicalOutcome;
use App\Models\Competition;
use App\Models\EvaluationScore;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use Illuminate\Support\Carbon;

/**
 * Predlog datuma sjednica za Word odluku MMSP-a.
 * Ručna korekcija na stranici odluke ne prolazi kroz ovu klasu i ne upisuje se u bazu.
 */
class MmspDecisionSessionDates
{
    /**
     * @return array{first: ?string, second: ?string, third: ?string}
     */
    public function forCompetition(Competition $competition): array
    {
        if ($competition->type !== CompetitionProfileResolver::TYPE_CANONICAL) {
            return ['first' => null, 'second' => null, 'third' => null];
        }

        return [
            'first' => $this->calendarDate($this->administrativeReviewCompletedAt($competition)),
            'second' => $this->calendarDate($this->latestCompletedScore($competition)),
            'third' => $this->calendarDate($this->latestSavedConclusion($competition)),
        ];
    }

    /**
     * Najkasniji trenutak prvobitne administrativne provjere, prije odluke o prigovoru.
     * Potpuna prijava završava se prvom ocjenom potpunosti, nepotpuna uspješno poslatom obavijesti.
     */
    private function administrativeReviewCompletedAt(Competition $competition): ?string
    {
        $applicationIds = Application::query()
            ->where('competition_id', $competition->id)
            ->where('status', '!=', 'draft')
            ->whereHas('finalClaim')
            ->pluck('id');
        if ($applicationIds->isEmpty()) {
            return null;
        }

        $originalIds = ApplicationCompletenessAssessment::query()
            ->selectRaw('min(id) as id')
            ->whereIn('application_id', $applicationIds)
            ->groupBy('application_id')
            ->pluck('id');
        if ($originalIds->count() !== $applicationIds->count()) {
            return null;
        }

        $assessments = ApplicationCompletenessAssessment::query()
            ->whereIn('id', $originalIds)
            ->get();
        $closingAt = null;
        foreach ($assessments as $assessment) {
            $closedAt = $assessment->outcome === ApplicationCompletenessAssessment::COMPLETE
                ? $assessment->recorded_at
                : $assessment->notice_sent_at;
            if ($closedAt === null) {
                return null;
            }

            $closedAt = Carbon::parse($closedAt);
            if ($closingAt === null || $closedAt->greaterThan($closingAt)) {
                $closingAt = $closedAt;
            }
        }

        return $closingAt?->toDateTimeString();
    }

    private function latestCompletedScore(Competition $competition): ?string
    {
        $value = EvaluationScore::query()
            ->whereHas('application', function ($query) use ($competition) {
                $query->where('competition_id', $competition->id);
            })
            ->whereNotNull('completed_at')
            ->max('completed_at');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function latestSavedConclusion(Competition $competition): ?string
    {
        $value = CanonicalOutcome::query()
            ->where('competition_id', $competition->id)
            ->max('updated_at');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function calendarDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->timezone((string) config('app.timezone'))->toDateString();
    }
}
