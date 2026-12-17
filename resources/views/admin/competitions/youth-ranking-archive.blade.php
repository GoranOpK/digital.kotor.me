@extends('layouts.app')

@section('content')
@php
    $competition->loadMissing('upNumber');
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
    $scoreClass = function ($application): string {
        $score = (float) $application->final_score;
        if ($score >= 40) {
            return 'score-high';
        }

        return $score >= 30 ? 'score-medium' : 'score-low';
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
    $statusText = function ($application) use ($decisionText): string {
        if ($application->commission_decision === 'odbija') {
            return 'Odbijena prijava';
        }
        if ($application->status === 'approved' && $application->commission_decision === 'podrzava_potpuno') {
            return 'Dobitnik sredstava';
        }
        if (filled($application->commission_decision)) {
            return $decisionText($application);
        }
        if ($application->ranking_position !== null && $application->final_score !== null && bccomp((string) $application->final_score, '30', 2) < 0) {
            return 'Ispod bodovnog praga';
        }

        return 'nije sačuvan';
    };
    $typeText = function ($application): string {
        $type = trim((string) ($application->applicant_type ?? ''));
        $registration = trim((string) ($application->registration_form ?? ''));
        if ($type === '' && $registration === '') {
            return '—';
        }
        $label = \App\Support\PrivateInstitutionDisplay::youthApplicantTypeLabel($application);
        $stage = match ($application->business_stage) {
            'započinjanje' => 'Započinjanje',
            'razvoj' => 'Razvoj',
            default => null,
        };

        return $stage ? $label.' - '.$stage : $label;
    };
    $authorLine = function ($application): ?string {
        $name = trim((string) ($application->commission_decision_author_name ?? ''));
        $dateText = $application->commission_decision_date ? $application->commission_decision_date->format('d.m.Y') : '';
        if ($name === '' && $dateText === '') {
            return null;
        }

        return $name !== '' && $dateText !== '' ? $name.' | '.$dateText : ($name !== '' ? $name : $dateText);
    };
    $hasDecisionFact = function ($application) use ($authorLine): bool {
        return filled($application->commission_decision)
            || filled($application->commission_justification)
            || $authorLine($application) !== null
            || ($application->approved_amount !== null && $application->approved_amount !== '');
    };
@endphp
<style>
    .youth-ranking-print-root { --youth-ranking-primary: #0B3D91; margin-bottom: 24px; }
    .youth-ranking-list-card { background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .youth-ranking-print-root .obrazac-zaglavlje { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
    .youth-ranking-print-root .obrazac-zaglavlje-top { display: flex; align-items: flex-start; gap: 20px; }
    .youth-ranking-print-root .obrazac-grb { flex-shrink: 0; line-height: 0; }
    .youth-ranking-print-root .obrazac-grb img { height: 2cm; width: auto; display: block; }
    .youth-ranking-print-root .obrazac-org { flex: 1; font-size: 13px; line-height: 1.5; color: #111; }
    .youth-ranking-print-root .obrazac-org p { margin: 0 0 2px 0; }
    .youth-ranking-print-root .obrazac-contact { text-align: right; font-size: 13px; line-height: 1.5; color: #111; }
    .youth-ranking-print-root .obrazac-contact p { margin: 0 0 2px 0; }
    .youth-ranking-print-root .obrazac-broj-i-naslov { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb; }
    .youth-ranking-print-root .obrazac-broj-prijave { font-size: 13px; color: #374151; font-weight: 500; }
    .youth-ranking-print-root .obrazac-naslov-prijava { width: 100%; text-align: center; font-size: 22px; font-weight: 700; letter-spacing: 0.02em; color: #111; margin: 8px 0 0 0; text-transform: uppercase; }
    .youth-ranking-print-root .obrazac-podnaslov { text-align: center; font-size: 13px; line-height: 1.5; color: #374151; margin: 4px 0 0 0; }
    .youth-ranking-list-card > h2 { font-size: 20px; font-weight: 700; color: var(--youth-ranking-primary); margin: 0 0 20px; padding-bottom: 12px; border-bottom: 2px solid #e5e7eb; }
    .youth-ranking-print-root .commission-decision-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .youth-ranking-print-root .commission-decision-table th,
    .youth-ranking-print-root .commission-decision-table td { padding: 10px 12px; border: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
    .youth-ranking-print-root .commission-decision-table th { width: 28%; font-weight: 600; background: #f9fafb; color: #374151; font-size: 13px; }
    .youth-ranking-print-root .commission-decision-table td { color: #374151; font-size: 14px; }
    .youth-ranking-print-root .commission-decision-table .commission-decision-name th { width: auto; background: #fff; font-size: 16px; font-weight: 700; color: #0B3D91; }
    .youth-ranking-table-wrap { width: 100%; overflow-x: auto; }
    .youth-ranking-print-root table { width: 100%; min-width: 640px; border-collapse: collapse; }
    .youth-ranking-print-root th, .youth-ranking-print-root td { padding: 12px; text-align: left; border-bottom: 1px solid #e5e7eb; }
    .youth-ranking-print-root th { font-weight: 600; color: #374151; font-size: 12px; text-transform: uppercase; background: #f9fafb; }
    .youth-ranking-print-root .ranking-badge { display: inline-block; width: 32px; height: 32px; background: var(--youth-ranking-primary); color: #fff; border-radius: 50%; text-align: center; line-height: 32px; font-weight: 700; font-size: 14px; }
    .youth-ranking-print-root .score-badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 14px; font-weight: 600; white-space: nowrap; }
    .youth-ranking-print-root .score-high { background: #d1fae5; color: #065f46; }
    .youth-ranking-print-root .score-medium { background: #fef3c7; color: #92400e; }
    .youth-ranking-print-root .score-low { background: #fee2e2; color: #991b1b; }
    .youth-ranking-print-root .youth-ranking-print-btn { background: #6b7280; color: #fff; border: none; cursor: pointer; padding: 10px 20px; border-radius: 8px; font-weight: 600; }
    @media (max-width: 768px) {
        .youth-ranking-print-root .obrazac-zaglavlje-top { flex-wrap: wrap; }
        .youth-ranking-print-root .obrazac-contact { text-align: left; }
        .youth-ranking-print-root .obrazac-naslov-prijava { font-size: 18px; }
        .youth-ranking-print-root th, .youth-ranking-print-root td { padding: 8px; font-size: 12px; }
        .youth-ranking-print-root .ranking-badge { width: 28px; height: 28px; line-height: 28px; font-size: 12px; }
    }
    @media print {
        body.youth-ranking-print nav, body.youth-ranking-print header, body.youth-ranking-print footer,
        body.youth-ranking-print .page-header, body.youth-ranking-print .form-card, body.youth-ranking-print .filters,
        body.youth-ranking-print .youth-ranking-no-print,
        body.youth-ranking-print .container > *:not(.youth-ranking-print-root) { display: none !important; }
        body.youth-ranking-print .youth-ranking-print-root.youth-ranking-print-target { position: static; box-shadow: none; border: none; border-radius: 0; padding: 0; margin: 0; background: #fff; }
        body.youth-ranking-print .youth-ranking-print-root .obrazac-zaglavlje,
        body.youth-ranking-print .youth-ranking-list-card { box-shadow: none; border: none !important; border-radius: 0; padding: 0 0 8px 0; margin-bottom: 8px; }
        body.youth-ranking-print .youth-ranking-print-root table { min-width: 0; font-size: 8pt; }
        body.youth-ranking-print .youth-ranking-print-root th,
        body.youth-ranking-print .youth-ranking-print-root td { border: 1px solid #000 !important; padding: 3px 4px !important; font-size: 8pt !important; background: transparent !important; color: #000 !important; }
        body.youth-ranking-print .youth-ranking-print-root .ranking-badge { background: transparent !important; color: #000 !important; border: 1px solid #000; width: 22px; height: 22px; line-height: 22px; font-size: 8pt; }
        body.youth-ranking-print .youth-ranking-print-root .score-badge { background: transparent !important; color: #000 !important; border: none; padding: 0; font-size: 8pt; }
        body.youth-ranking-print .youth-ranking-print-root .below-minimum-heading { background: transparent !important; color: #000 !important; border: none !important; box-shadow: none !important; padding: 0 0 6px 0 !important; font-size: 9pt !important; }
        body.youth-ranking-print .youth-ranking-table-wrap { overflow: visible; }
    }
</style>
<script>
    window.printYouthPreliminaryRanking = function (button) {
        var root = button && typeof button.closest === 'function' ? button.closest('.youth-ranking-print-root') : null;
        if (!root) { return; }
        var cleaned = false;
        var done = function () {
            if (cleaned) { return; }
            cleaned = true;
            document.body.classList.remove('youth-ranking-print');
            root.classList.remove('youth-ranking-print-target');
            window.removeEventListener('afterprint', done);
        };
        window.addEventListener('afterprint', done);
        document.body.classList.add('youth-ranking-print');
        root.classList.add('youth-ranking-print-target');
        window.print();
    };
</script>
<div class="admin-page" style="background: #f9fafb; min-height: 100vh; padding: 24px 0;">
<div class="container mx-auto px-4">
    <div class="youth-ranking-print-root" data-testid="youth-ranking-archive">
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
            <div class="obrazac-broj-i-naslov">
                <div class="obrazac-broj-prijave">Konkurs: {{ $competition->upNumber?->number ?? '—' }} / {{ $competition->year ?? '' }}</div>
            </div>
            <h1 class="obrazac-naslov-prijava">RANG LISTA BIZNIS PLANOVA</h1>
            <p class="obrazac-podnaslov">{{ $competition->title }}</p>
        </div>

        @if(! $hasSavedRanking && $applications->isEmpty())
            <p data-testid="archived-ranking-missing" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::MISSING_RANKING_MESSAGE }}</p>
        @else
            <div class="youth-ranking-list-card">
                <h2>{{ $confirmed ? 'Konačna rang-lista' : ($hasSavedRanking ? 'Sačuvana rang-lista' : 'Djelimično sačuvani podaci') }}</h2>
                @unless($confirmed)
                    <p data-testid="archived-ranking-partial" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::PARTIAL_RANKING_MESSAGE }}</p>
                @endunless
                @if($above->isNotEmpty())
                    <div class="youth-ranking-table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 60px;">Poz.</th>
                                    <th>Naziv biznis plana</th>
                                    <th>Podnosilac</th>
                                    <th>Tip</th>
                                    <th style="text-align: center;">Ocjena</th>
                                    <th style="text-align: right;">Traženi iznos</th>
                                    <th style="text-align: right;">Odobreni iznos</th>
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($above as $application)
                                    <tr data-testid="archived-ranking-row" style="{{ $application->status === 'approved' ? 'background: #d1fae5;' : '' }}">
                                        <td><span class="ranking-badge">{{ $application->ranking_position }}</span></td>
                                        <td>{{ $application->business_plan_name }}</td>
                                        <td>{{ $participantName($application) }}</td>
                                        <td>{{ $typeText($application) }}</td>
                                        <td style="text-align: center;"><span class="score-badge {{ $scoreClass($application) }}">{{ $scoreText($application) }}</span></td>
                                        <td style="text-align: right;">{{ $amountText($application->requested_amount) }}</td>
                                        <td style="text-align: right;">@if($application->approved_amount !== null && $application->approved_amount !== '')<strong>{{ $amountText($application->approved_amount) }}</strong>@else<span style="color: #6b7280;">—</span>@endif</td>
                                        <td style="text-align: center;">
                                            @if($statusText($application) === 'Odbijena prijava')
                                                <span class="score-badge score-low">Odbijena prijava</span>
                                            @elseif($statusText($application) === 'Dobitnik sredstava')
                                                <span style="font-weight: 600;">✓ Dobitnik sredstava</span>
                                            @else
                                                <span style="color: #6b7280;">{{ $statusText($application) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if($below->isNotEmpty())
                    <div class="below-minimum-section" style="margin-top: 48px; padding-top: 32px; border-top: 4px solid #374151;">
                        <div class="below-minimum-heading" style="background: #374151; color: #fff; padding: 14px 24px; margin-top: -32px; margin-bottom: 24px; border-radius: 8px; font-weight: 700; font-size: 16px; text-align: center;">——— Prijave ispod minimuma (30 bodova) ———</div>
                        <h3 style="font-size: 16px; font-weight: 600; color: #6b7280; margin-bottom: 16px;">Prijave sa manje od 30 bodova</h3>
                        <div class="youth-ranking-table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">Poz.</th>
                                        <th>Naziv biznis plana</th>
                                        <th>Podnosilac</th>
                                        <th>Tip</th>
                                        <th style="text-align: center;">Ocjena</th>
                                        <th style="text-align: right;">Traženi iznos</th>
                                        <th style="text-align: right;">Odobreni iznos</th>
                                        <th style="text-align: center;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($below as $application)
                                        <tr data-testid="archived-ranking-row" style="background: #f9fafb;">
                                            <td><span class="ranking-badge">{{ $application->ranking_position }}</span></td>
                                            <td>{{ $application->business_plan_name }}</td>
                                            <td>{{ $participantName($application) }}</td>
                                            <td>{{ $typeText($application) }}</td>
                                            <td style="text-align: center;"><span class="score-badge score-low">{{ $scoreText($application) }}</span></td>
                                            <td style="text-align: right;">{{ $amountText($application->requested_amount) }}</td>
                                            <td style="text-align: right;">{{ $amountText($application->approved_amount) }}</td>
                                            <td style="text-align: center;"><span class="score-badge score-low">{{ $statusText($application) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
                @if($unscored->isNotEmpty() || $unranked->isNotEmpty())
                    <h3 data-testid="archived-ranking-unscored">Djelimično sačuvani podaci</h3>
                    <div class="youth-ranking-table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Poz.</th>
                                    <th>Naziv biznis plana</th>
                                    <th>Podnosilac</th>
                                    <th>Tip</th>
                                    <th style="text-align: center;">Ocjena</th>
                                    <th style="text-align: right;">Traženi iznos</th>
                                    <th style="text-align: right;">Odobreni iznos</th>
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($unscored->concat($unranked) as $application)
                                    <tr data-testid="archived-ranking-partial-row">
                                        <td>{{ $application->ranking_position ?? '—' }}</td>
                                        <td>{{ $application->business_plan_name }}</td>
                                        <td>{{ $participantName($application) }}</td>
                                        <td>{{ $typeText($application) }}</td>
                                        <td style="text-align: center;">{{ $scoreText($application) }}</td>
                                        <td style="text-align: right;">{{ $amountText($application->requested_amount) }}</td>
                                        <td style="text-align: right;">{{ $amountText($application->approved_amount) }}</td>
                                        <td style="text-align: center;">{{ $statusText($application) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @php $decisionRows = $applications->filter(fn ($application) => $hasDecisionFact($application)); @endphp
                @if($decisionRows->isNotEmpty())
                    <div class="info-card commission-decision-section" style="background: transparent; box-shadow: none; padding: 24px 0 0; margin-bottom: 0;">
                        <h2>Zaključak komisije i obrazloženje</h2>
                        @foreach($decisionRows as $application)
                            <div class="commission-decision-block commission-decision-block-saved" style="background: #f9fafb; padding: 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e5e7eb;">
                                <table class="commission-decision-table">
                                    <tbody>
                                        <tr class="commission-decision-name"><th colspan="2">{{ $application->business_plan_name }}</th></tr>
                                        <tr><th>Podnosilac</th><td>{{ $participantName($application) }}</td></tr>
                                        <tr><th>Pozicija</th><td>{{ $application->ranking_position !== null ? '#'.$application->ranking_position : '—' }}</td></tr>
                                        <tr><th>Ocjena</th><td>{{ $scoreText($application) }}</td></tr>
                                        <tr><th>Zaključak</th><td>{{ $decisionText($application) }}</td></tr>
                                        <tr><th>Iznos odobrenih sredstava</th><td>{{ $amountText($application->approved_amount) }}</td></tr>
                                        <tr><th>Traženi iznos</th><td>{{ $amountText($application->requested_amount) }}</td></tr>
                                        @if($authorLine($application))
                                            <tr><th>Unio / Datum</th><td>{{ $authorLine($application) }}</td></tr>
                                        @endif
                                        @if(filled($application->commission_justification))
                                            <tr><th>Obrazloženje</th><td style="white-space: pre-wrap;">{{ $application->commission_justification }}</td></tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            @if($confirmed && $signatories->isNotEmpty())
                <div class="info-card" id="signature-block" data-testid="archived-ranking-signatures" style="padding: 16px 24px;">
                    <h2 style="margin-bottom: 12px; font-size: 18px;">Potpis komisije</h2>
                    <div style="margin-top: 16px; font-size: 13px; line-height: 1.5;">
                        <p style="margin-bottom: 14px;">Kotor, _______________ god.</p>
                        @php $clanNum = 0; @endphp
                        @foreach($signatories as $member)
                            <div style="margin-bottom: 6px;">
                                <div style="font-weight: 600; color: #374151;">{{ $member->position === 'predsjednik' ? 'Predsjednik Komisije' : 'Član '.(++$clanNum) }}</div>
                                <div style="margin: 2px 0 0 0;">{{ $member->name ?? '' }}</div>
                                <div style="width: 200px; border-bottom: 1px solid #111; min-height: 1px; margin-top: 8px;"></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @if($canPrint)
                <div class="youth-ranking-no-print no-print" style="margin: 24px 0 8px 0; text-align: center;">
                    <button type="button" onclick="printYouthPreliminaryRanking(this);" class="youth-ranking-print-btn" data-testid="archived-ranking-print">Štampaj rang-listu</button>
                </div>
            @endif
        @endif
    </div>
    <div class="no-print" style="margin: 24px 0 8px 0; text-align: center;">
        <a href="{{ route('admin.competitions.show', $competition) }}" class="btn btn-primary" style="display: inline-block; margin: 0 8px; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; background: #0B3D91; color: #fff;">Nazad</a>
    </div>
</div>
</div>
@endsection
