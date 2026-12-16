@extends('layouts.app')

@section('content')
@php
    $ranked = $applications->filter(fn ($application) => $application->ranking_position !== null)->values();
    $unranked = $applications->filter(fn ($application) => $application->ranking_position === null)->values();
    $storedScore = function ($application): ?string {
        if ($application->final_score === null || $application->final_score === '') {
            return null;
        }

        return (string) $application->final_score;
    };
    $above = $ranked->filter(fn ($application) => $storedScore($application) !== null && bccomp($storedScore($application), '30', 2) >= 0)->values();
    $below = $ranked->filter(fn ($application) => $storedScore($application) !== null && bccomp($storedScore($application), '30', 2) < 0)->values();
    $unscored = $ranked->filter(fn ($application) => $storedScore($application) === null)->values();
    $applicantName = function ($application): string {
        $form = $application->canonicalApplicantForm;
        if ($form?->legal_form === \App\Support\CanonicalLegalForm::USTANOVA) {
            $institution = trim((string) $form->company_name);

            return $institution === ''
                ? \App\Support\PrivateInstitutionDisplay::LEGAL_FORM
                : $institution.' — '.\App\Support\PrivateInstitutionDisplay::LEGAL_FORM;
        }
        if ($form?->legal_form === \App\Support\CanonicalLegalForm::DRUSTVO) {
            $name = trim((string) $form->company_name);
        } else {
            $name = trim((string) ($form->person_name ?? ''));
        }
        if ($name === '') {
            $name = trim((string) ($application->founder_name ?? ''));
        }

        return $name !== '' ? $name : '—';
    };
    $money = fn ($amount): string => $amount === null || $amount === '' ? '—' : number_format((float) $amount, 2, ',', '.').' €';
    $needed = function ($application) use ($money): string {
        $plan = $application->canonicalInvestmentPlan;

        return $plan !== null && $plan->isFrozen() ? $money($plan->total_investment) : '—';
    };
    $subsidy = function ($application): string {
        $plan = $application->canonicalInvestmentPlan;
        if ($plan === null || ! $plan->isFrozen() || ! \App\Support\CanonicalSubsidyType::isValid($plan->subsidy_type)) {
            return '—';
        }

        return \App\Support\CanonicalSubsidyType::label($plan->subsidy_type);
    };
@endphp
<style>
    .archive-ranking { background: #f9fafb; min-height: 100vh; padding: 24px 0; }
    .archive-ranking h1 { color: #0B3D91; font-size: 22px; margin: 0 0 8px; }
    .archive-ranking table { width: 100%; border-collapse: collapse; background: #fff; }
    .archive-ranking th, .archive-ranking td { padding: 10px 12px; border: 1px solid #e5e7eb; text-align: left; font-size: 14px; }
    .archive-ranking th { background: #f9fafb; }
    .archive-ranking .ranking-badge { font-weight: 700; color: #0B3D91; }
    .archive-ranking .below-minimum-heading { background: #374151; color: #fff; padding: 14px 24px; border-radius: 8px; font-weight: 700; text-align: center; }
    @media print {
        .archive-ranking .no-print { display: none !important; }
        nav, header, footer { display: none !important; }
    }
</style>
<div class="archive-ranking" data-testid="mmsp-ranking-archive">
    <div class="container mx-auto px-4">
        <h1>RANG LISTA</h1>
        <p>{{ $competition->title }}</p>
        @if(! $hasSavedRanking && $applications->isEmpty())
            <p data-testid="archived-ranking-missing" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::MISSING_RANKING_MESSAGE }}</p>
        @else
            <h2>{{ $confirmed ? 'Konačna rang-lista' : ($hasSavedRanking ? 'Sačuvana rang-lista' : 'Djelimično sačuvani podaci') }}</h2>
            @unless($confirmed)
                <p data-testid="archived-ranking-partial" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::PARTIAL_RANKING_MESSAGE }}</p>
            @endunless
            @foreach(['above' => $above, 'below' => $below] as $band => $rows)
                @if($rows->isNotEmpty())
                    @if($band === 'below')
                        <div class="below-minimum-heading" style="margin-top: 32px;">——— Ispod praga od 30 bodova ———</div>
                    @endif
                    <table>
                        <thead>
                            <tr>
                                <th>Poz.</th>
                                <th>Vrsta subvencije</th>
                                <th>Podnosilac</th>
                                <th>Ocjena</th>
                                <th>Potrebna sredstva</th>
                                <th>Odobrena sredstva</th>
                                <th>Odluka</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $application)
                                @php $outcome = $outcomes->get((int) $application->id); @endphp
                                <tr data-testid="archived-ranking-row">
                                    <td><span class="ranking-badge">{{ $application->ranking_position }}</span></td>
                                    <td>{{ $subsidy($application) }}</td>
                                    <td>{{ $applicantName($application) }}</td>
                                    <td>{{ $storedScore($application) === null ? '—' : number_format((float) $storedScore($application), 2).' / 50' }}</td>
                                    <td>{{ $needed($application) }}</td>
                                    <td>{{ $outcome?->isSupport() ? $money($outcome->approved_amount) : '—' }}</td>
                                    <td>
                                        @if($outcome)
                                            {{ $outcome->isSupport() ? 'Podržava' : 'Odbija' }}
                                            @if(! $outcome->isSupport() && filled($outcome->rejection_reason))
                                                <div>{{ \App\Models\CanonicalOutcome::REASON_LABELS[$outcome->rejection_reason] ?? $outcome->rejection_reason }}</div>
                                            @endif
                                        @else
                                            nije sačuvana
                                        @endif
                                    </td>
                                </tr>
                                @if($outcome && (filled($outcome->justification) || filled($outcome->remarks) || $outcome->confirmed_at))
                                    <tr>
                                        <td colspan="7">
                                            @if($outcome->confirmed_at)
                                                <div>Unio / Datum: {{ trim((string) ($outcome->recordedBy?->name ?? '')) }} | {{ $outcome->confirmed_at->format('d.m.Y') }}</div>
                                            @endif
                                            @if(filled($outcome->justification))
                                                <div style="white-space: pre-wrap;">Obrazloženje: {{ $outcome->justification }}</div>
                                            @endif
                                            @if(filled($outcome->remarks))
                                                <div style="white-space: pre-wrap;">Napomene: {{ $outcome->remarks }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endforeach
            @if($unscored->isNotEmpty() || $unranked->isNotEmpty())
                <h3 data-testid="archived-ranking-unscored">Djelimično sačuvani podaci</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Poz.</th>
                            <th>Podnosilac</th>
                            <th>Ocjena</th>
                            <th>Odluka</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unscored->concat($unranked) as $application)
                            @php $outcome = $outcomes->get((int) $application->id); @endphp
                            <tr data-testid="archived-ranking-partial-row">
                                <td>{{ $application->ranking_position ?? '—' }}</td>
                                <td>{{ $applicantName($application) }}</td>
                                <td>{{ $storedScore($application) === null ? '—' : number_format((float) $storedScore($application), 2).' / 50' }}</td>
                                <td>
                                    {{ $outcome ? ($outcome->isSupport() ? 'Podržava' : 'Odbija') : 'nije sačuvana' }}
                                    @if(filled($outcome?->justification))
                                        <div style="white-space: pre-wrap;">Obrazloženje: {{ $outcome->justification }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if($confirmed && $signatories->isNotEmpty())
                <div id="signature-block" data-testid="archived-ranking-signatures">
                    <h2>Potpis komisije</h2>
                    @php $clanNum = 0; @endphp
                    @foreach($signatories as $member)
                        <div>
                            <strong>{{ $member->position === 'predsjednik' ? 'Predsjednik Komisije' : 'Član '.(++$clanNum) }}</strong>
                            <div>{{ $member->name }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
        <div class="no-print" style="margin-top: 24px;">
            @if($canPrint)
                <button type="button" onclick="window.print();" data-testid="archived-ranking-print">Štampaj rang-listu</button>
            @endif
            <a href="{{ route('admin.competitions.show', $competition) }}">Nazad</a>
        </div>
    </div>
</div>
@endsection
