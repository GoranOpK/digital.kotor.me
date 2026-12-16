@extends('layouts.app')

@section('content')
@php
    $ranked = $applications->filter(fn ($application) => $application->ranking_position !== null)->values();
    $unranked = $applications->filter(fn ($application) => $application->ranking_position === null)->values();
    $above = $ranked->filter(function ($application) {
        return $application->final_score !== null && bccomp((string) $application->final_score, '30', 2) >= 0;
    })->values();
    $below = $ranked->filter(function ($application) {
        return $application->final_score !== null && bccomp((string) $application->final_score, '30', 2) < 0;
    })->values();
    $unscored = $ranked->filter(fn ($application) => $application->final_score === null)->values();
    $scoreText = function ($application): string {
        return $application->final_score === null ? '—' : number_format((float) $application->final_score, 2).' / 56';
    };
    $amountText = function ($amount): string {
        return $amount === null || $amount === '' ? '—' : number_format((float) $amount, 2, ',', '.').' €';
    };
    $decisionText = function ($application): string {
        return match ($application->commission_decision) {
            'podrzava_potpuno' => 'Podržava u potpunosti',
            'odbija' => 'Odbija',
            default => filled($application->commission_decision) ? (string) $application->commission_decision : 'nije sačuvan',
        };
    };
@endphp
<style>
    .archive-ranking { background: #f9fafb; min-height: 100vh; padding: 24px 0; }
    .archive-ranking .obrazac-zaglavlje { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
    .archive-ranking .obrazac-zaglavlje-top { display: flex; justify-content: space-between; gap: 16px; }
    .archive-ranking .obrazac-grb img { width: 72px; height: auto; }
    .archive-ranking .obrazac-org, .archive-ranking .obrazac-contact { font-size: 13px; line-height: 1.4; }
    .archive-ranking .obrazac-org p, .archive-ranking .obrazac-contact p { margin: 0 0 2px; }
    .archive-ranking h1 { color: #0B3D91; text-align: center; font-size: 22px; margin: 20px 0 8px; }
    .archive-ranking table { width: 100%; border-collapse: collapse; background: #fff; }
    .archive-ranking th, .archive-ranking td { padding: 10px 12px; border: 1px solid #e5e7eb; text-align: left; font-size: 14px; }
    .archive-ranking th { background: #f9fafb; }
    .archive-ranking .ranking-badge { display: inline-block; min-width: 28px; text-align: center; font-weight: 700; color: #0B3D91; }
    .archive-ranking .below-minimum-heading { background: #374151; color: #fff; padding: 14px 24px; border-radius: 8px; font-weight: 700; text-align: center; }
    @media print {
        .archive-ranking .no-print { display: none !important; }
        nav, header, footer { display: none !important; }
    }
</style>
<div class="archive-ranking" data-testid="youth-ranking-archive">
    <div class="container mx-auto px-4">
        <div class="obrazac-zaglavlje">
            <div class="obrazac-zaglavlje-top">
                <div class="obrazac-grb">
                    <img src="{{ asset('images/srednji_grb.png') }}" alt="Grb Opštine Kotor" onerror="this.onerror=null; this.src='{{ asset('images/srednji_grb.svg') }}';">
                </div>
                <div class="obrazac-org">
                    <p><strong>Crna Gora</strong></p>
                    <p>Opština Kotor</p>
                    <p>Sekretarijat za razvoj preduzetništva</p>
                    <p>komunalne poslove i saobraćaj</p>
                </div>
                <div class="obrazac-contact">
                    <p>Stari grad 317</p>
                    <p>85330 Kotor, Crna Gora</p>
                    <p>tel. +382(0)32 325 865</p>
                    <p>privreda@kotor.me</p>
                    <p>www.kotor.me</p>
                </div>
            </div>
            <h1>RANG LISTA BIZNIS PLANOVA</h1>
            <p style="text-align: center; margin: 0;">{{ $competition->title }}</p>
        </div>

        @if(! $hasSavedRanking && $applications->isEmpty())
            <p data-testid="archived-ranking-missing" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::MISSING_RANKING_MESSAGE }}</p>
        @else
            <h2>{{ $confirmed ? 'Konačna rang-lista' : ($hasSavedRanking ? 'Sačuvana rang-lista' : 'Djelimično sačuvani podaci') }}</h2>
            @unless($confirmed)
                <p data-testid="archived-ranking-partial" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::PARTIAL_RANKING_MESSAGE }}</p>
            @endunless
            @if($above->isNotEmpty())
                <table>
                    <thead>
                        <tr>
                            <th>Poz.</th>
                            <th>Naziv biznis plana</th>
                            <th>Podnosilac</th>
                            <th>Ocjena</th>
                            <th>Traženi iznos</th>
                            <th>Odobreni iznos</th>
                            <th>Zaključak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($above as $application)
                            <tr data-testid="archived-ranking-row">
                                <td><span class="ranking-badge">{{ $application->ranking_position }}</span></td>
                                <td>{{ $application->business_plan_name }}</td>
                                <td>{{ $participantName($application) }}</td>
                                <td>{{ $scoreText($application) }}</td>
                                <td>{{ $amountText($application->requested_amount) }}</td>
                                <td>{{ $amountText($application->approved_amount) }}</td>
                                <td>{{ $decisionText($application) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if($below->isNotEmpty())
                <div style="margin-top: 32px;">
                    <div class="below-minimum-heading">——— Prijave ispod minimuma (30 bodova) ———</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Poz.</th>
                                <th>Naziv biznis plana</th>
                                <th>Podnosilac</th>
                                <th>Ocjena</th>
                                <th>Traženi iznos</th>
                                <th>Odobreni iznos</th>
                                <th>Zaključak</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($below as $application)
                                <tr data-testid="archived-ranking-row">
                                    <td><span class="ranking-badge">{{ $application->ranking_position }}</span></td>
                                    <td>{{ $application->business_plan_name }}</td>
                                    <td>{{ $participantName($application) }}</td>
                                    <td>{{ $scoreText($application) }}</td>
                                    <td>{{ $amountText($application->requested_amount) }}</td>
                                    <td>{{ $amountText($application->approved_amount) }}</td>
                                    <td>{{ $decisionText($application) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($unscored->isNotEmpty() || $unranked->isNotEmpty())
                <h3 data-testid="archived-ranking-unscored">Djelimično sačuvani podaci</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Poz.</th>
                            <th>Naziv biznis plana</th>
                            <th>Podnosilac</th>
                            <th>Ocjena</th>
                            <th>Zaključak</th>
                            <th>Odobreni iznos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unscored->concat($unranked) as $application)
                            <tr data-testid="archived-ranking-partial-row">
                                <td>{{ $application->ranking_position ?? '—' }}</td>
                                <td>{{ $application->business_plan_name }}</td>
                                <td>{{ $participantName($application) }}</td>
                                <td>{{ $scoreText($application) }}</td>
                                <td>{{ $decisionText($application) }}</td>
                                <td>{{ $amountText($application->approved_amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @foreach($applications as $application)
                @if(filled($application->commission_justification) || $application->commission_decision_date || filled($application->commission_decision_author_name))
                    <table style="margin-top: 16px;">
                        <tbody>
                            <tr><th colspan="2">{{ $application->business_plan_name }}</th></tr>
                            <tr><th>Zaključak</th><td>{{ $decisionText($application) }}</td></tr>
                            <tr><th>Odobreni iznos</th><td>{{ $amountText($application->approved_amount) }}</td></tr>
                            @if(filled($application->commission_decision_author_name) || $application->commission_decision_date)
                                <tr>
                                    <th>Unio / Datum</th>
                                    <td>
                                        {{ $application->commission_decision_author_name }}
                                        @if($application->commission_decision_date)
                                            | {{ $application->commission_decision_date->format('d.m.Y') }}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            @if(filled($application->commission_justification))
                                <tr><th>Obrazloženje</th><td style="white-space: pre-wrap;">{{ $application->commission_justification }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                @endif
            @endforeach
            @if($confirmed && $signatories->isNotEmpty())
                <div id="signature-block" data-testid="archived-ranking-signatures" style="margin-top: 24px;">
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

        <div class="no-print" style="margin-top: 24px; text-align: center;">
            @if($canPrint)
                <button type="button" onclick="window.print();" data-testid="archived-ranking-print">Štampaj rang-listu</button>
            @endif
            <a href="{{ route('admin.competitions.show', $competition) }}">Nazad</a>
        </div>
    </div>
</div>
@endsection
