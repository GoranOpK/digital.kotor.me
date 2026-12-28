@extends('layouts.app')

@section('content')
@php
    $competition->loadMissing('upNumber');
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
    $scoreClass = function ($application) use ($storedScore): string {
        $score = (float) $storedScore($application);
        if ($score >= 40) {
            return 'score-high';
        }

        return $score >= 30 ? 'score-medium' : 'score-low';
    };
    $reasonText = function ($outcome): ?string {
        if ($outcome === null || $outcome->isSupport() || ! filled($outcome->rejection_reason)) {
            return null;
        }

        return \App\Models\CanonicalOutcome::REASON_LABELS[$outcome->rejection_reason] ?? $outcome->rejection_reason;
    };
    $authorLine = function ($outcome): ?string {
        if ($outcome?->confirmed_at === null) {
            return null;
        }
        $name = trim((string) ($outcome->recordedBy?->name ?? ''));
        $dateText = $outcome->confirmed_at->format('d.m.Y');

        return $name !== '' ? $name.' | '.$dateText : $dateText;
    };
@endphp
<style>
    .mmsp-ranking-print-root { --mmsp-ranking-primary: #0B3D91; margin-bottom: 24px; }
    .mmsp-ranking-list-card { background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 100%; min-width: 0; }
    .mmsp-ranking-print-root .obrazac-zaglavlje { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
    .mmsp-ranking-print-root .obrazac-zaglavlje-top { display: flex; align-items: flex-start; gap: 20px; }
    .mmsp-ranking-print-root .obrazac-grb { flex-shrink: 0; line-height: 0; }
    .mmsp-ranking-print-root .obrazac-grb img { height: 2cm; width: auto; display: block; }
    .mmsp-ranking-print-root .obrazac-org { flex: 1; font-size: 13px; line-height: 1.5; color: #111; }
    .mmsp-ranking-print-root .obrazac-org p { margin: 0 0 2px 0; }
    .mmsp-ranking-print-root .obrazac-contact { text-align: right; font-size: 13px; line-height: 1.5; color: #111; }
    .mmsp-ranking-print-root .obrazac-contact p { margin: 0 0 2px 0; }
    .mmsp-ranking-print-root .obrazac-broj-i-naslov { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb; }
    .mmsp-ranking-print-root .obrazac-broj-prijave { font-size: 13px; color: #374151; font-weight: 500; }
    .mmsp-ranking-print-root .obrazac-naslov-prijava { width: 100%; text-align: center; font-size: 22px; font-weight: 700; letter-spacing: 0.02em; color: #111; margin: 8px 0 0 0; text-transform: uppercase; }
    .mmsp-ranking-print-root .obrazac-podnaslov { text-align: center; font-size: 13px; line-height: 1.5; color: #374151; margin: 4px 0 0 0; }
    .mmsp-ranking-list-card > h2 { font-size: 20px; font-weight: 700; color: var(--mmsp-ranking-primary); margin: 0 0 20px; padding-bottom: 12px; border-bottom: 2px solid #e5e7eb; }
    .mmsp-ranking-table-wrap { display: block; width: 100%; max-width: 100%; min-width: 0; overflow-x: auto; box-sizing: border-box; }
    .mmsp-ranking-print-root table.mmsp-ranking-table { width: 100%; min-width: 640px; table-layout: fixed; border-collapse: separate; border-spacing: 0; margin: 0; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-pos { width: 8%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-subsidy { width: 20%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-applicant { width: 18%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-score { width: 12%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-needed { width: 14%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-approved { width: 14%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table col.mmsp-col-decision { width: 14%; }
    .mmsp-ranking-print-root table.mmsp-ranking-table th,
    .mmsp-ranking-print-root table.mmsp-ranking-table td { padding: 12px; text-align: left; border-bottom: 1px solid #e5e7eb; vertical-align: top; background-clip: padding-box; overflow-wrap: anywhere; }
    .mmsp-ranking-print-root table.mmsp-ranking-table th:first-child,
    .mmsp-ranking-print-root table.mmsp-ranking-table td:first-child { width: 4.5rem; min-width: 4.5rem; position: sticky; left: 0; z-index: 1; background: #fff; }
    .mmsp-ranking-print-root table.mmsp-ranking-table th:first-child { background: #f9fafb; }
    .mmsp-ranking-table-wrap.is-below table.mmsp-ranking-table td:first-child { background: #f9fafb; }
    .mmsp-ranking-print-root table.mmsp-ranking-table th { font-weight: 600; color: #374151; font-size: 12px; text-transform: uppercase; background: #f9fafb; }
    .mmsp-ranking-print-root .ranking-badge { display: inline-block; width: 32px; height: 32px; background: var(--mmsp-ranking-primary); color: #fff; border-radius: 50%; text-align: center; line-height: 32px; font-weight: 700; font-size: 14px; }
    .mmsp-ranking-print-root .score-badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 14px; font-weight: 600; white-space: nowrap; }
    .mmsp-ranking-print-root .score-high { background: #d1fae5; color: #065f46; }
    .mmsp-ranking-print-root .score-medium { background: #fef3c7; color: #92400e; }
    .mmsp-ranking-print-root .score-low { background: #fee2e2; color: #991b1b; }
    .mmsp-ranking-print-root .mmsp-ranking-reason { display: block; margin-top: 6px; font-size: 12px; font-weight: 600; line-height: 1.35; text-align: left; color: #374151; }
    .mmsp-ranking-print-root .mmsp-ranking-print-btn { background: #6b7280; color: #fff; border: none; cursor: pointer; padding: 10px 20px; border-radius: 8px; font-weight: 600; }
    .mmsp-ranking-conclusions { margin-top: 0; padding-top: 24px; }
    .mmsp-ranking-conclusions > h2, .mmsp-ranking-signatures > h2 { font-size: 18px; font-weight: 700; color: var(--mmsp-ranking-primary); margin: 0 0 12px; }
    .mmsp-ranking-conclusion { background: #f9fafb; padding: 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e5e7eb; }
    .mmsp-ranking-print-root table.mmsp-conclusion-table { width: 100%; border-collapse: collapse; margin: 0; min-width: 0; }
    .mmsp-ranking-print-root table.mmsp-conclusion-table th,
    .mmsp-ranking-print-root table.mmsp-conclusion-table td { padding: 10px 12px; text-align: left; border: 1px solid #e5e7eb; vertical-align: top; font-size: 14px; }
    .mmsp-ranking-print-root table.mmsp-conclusion-table th { width: 28%; font-weight: 600; font-size: 13px; color: #374151; background: #f9fafb; }
    .mmsp-ranking-print-root table.mmsp-conclusion-table .mmsp-conclusion-name th { width: auto; font-size: 16px; font-weight: 700; color: #0B3D91; background: #fff; }
    @media (max-width: 768px) {
        .mmsp-ranking-print-root .obrazac-zaglavlje-top { flex-wrap: wrap; }
        .mmsp-ranking-print-root .obrazac-contact { text-align: left; }
        .mmsp-ranking-print-root .obrazac-naslov-prijava { font-size: 18px; }
        .mmsp-ranking-print-root table.mmsp-ranking-table th,
        .mmsp-ranking-print-root table.mmsp-ranking-table td { padding: 8px; font-size: 12px; }
        .mmsp-ranking-print-root .ranking-badge { width: 28px; height: 28px; line-height: 28px; font-size: 12px; }
    }
    @media print {
        @page { size: A4 portrait; margin: 8mm 10mm; }
        nav, header, footer, .mmsp-ranking-no-print, .no-print, form, button, select, textarea, input { display: none !important; }
        .admin-page { min-height: 0 !important; padding: 0 !important; background: #fff !important; }
        .container { max-width: none !important; padding: 0 !important; }
        body.mmsp-ranking-print .container > *:not(.mmsp-ranking-print-root) { display: none !important; }
        body.mmsp-ranking-print .mmsp-ranking-print-root { position: static; box-shadow: none; border: none; border-radius: 0; padding: 0; margin: 0; background: #fff; }
        .mmsp-ranking-print-root .obrazac-zaglavlje, .mmsp-ranking-list-card { box-shadow: none; border: none !important; border-radius: 0; padding: 0 0 4px 0; margin-bottom: 4px; }
        .mmsp-ranking-print-root .obrazac-zaglavlje { padding: 0 0 2px 0; }
        .mmsp-ranking-print-root .obrazac-zaglavlje-top { gap: 8px; }
        .mmsp-ranking-print-root .obrazac-grb img { height: 1.3cm; }
        .mmsp-ranking-print-root .obrazac-org p, .mmsp-ranking-print-root .obrazac-contact p { margin: 0; line-height: 1.2; }
        .mmsp-ranking-print-root .obrazac-broj-i-naslov { margin-top: 2px; padding-top: 2px; gap: 4px; }
        .mmsp-ranking-print-root .obrazac-naslov-prijava { font-size: 13pt; margin-top: 2px; }
        .mmsp-ranking-print-root .obrazac-org, .mmsp-ranking-print-root .obrazac-contact, .mmsp-ranking-print-root .obrazac-podnaslov, .mmsp-ranking-print-root .obrazac-broj-prijave { font-size: 8pt; }
        .mmsp-ranking-list-card > h2 { font-size: 12pt; margin: 0 0 6px; padding-bottom: 4px; }
        .mmsp-ranking-intro { margin-bottom: 4px !important; font-size: 8pt !important; }
        .mmsp-ranking-print-root .below-minimum-section { margin-top: 8px !important; padding-top: 6px !important; border-top-width: 1px !important; box-shadow: none !important; }
        .mmsp-ranking-print-root .below-minimum-heading { margin: 0 0 4px 0 !important; background: transparent !important; color: #000 !important; border: none !important; box-shadow: none !important; padding: 0 0 6px 0 !important; font-size: 9pt !important; }
        .mmsp-ranking-print-root .below-minimum-section h3 { font-size: 9pt !important; margin: 0 0 4px !important; }
        .mmsp-ranking-print-root table.mmsp-ranking-table thead { display: table-header-group; }
        .mmsp-ranking-print-root table.mmsp-ranking-table tr, .mmsp-ranking-conclusion, .mmsp-ranking-signatures { break-inside: avoid; page-break-inside: avoid; }
        .mmsp-ranking-conclusions { margin-top: 6px; }
        .mmsp-ranking-conclusions > h2, .mmsp-ranking-signatures > h2 { font-size: 11pt; margin: 0 0 4px; }
        .mmsp-ranking-conclusion { padding: 0; margin: 0 0 4px; border: none; background: transparent; box-shadow: none; }
        .mmsp-ranking-print-root table.mmsp-conclusion-table th, .mmsp-ranking-print-root table.mmsp-conclusion-table td { border: 1px solid #000 !important; padding: 2px 4px !important; font-size: 8pt !important; background: transparent !important; color: #000 !important; }
        .mmsp-ranking-signatures { padding: 2px 0 0 !important; margin: 2px 0 0 !important; font-size: 8pt !important; line-height: 1.2 !important; }
        .mmsp-ranking-signatures > div { margin-top: 2px !important; }
        .mmsp-ranking-signatures p { margin: 0 0 2px !important; }
        .mmsp-ranking-signatures div { margin-top: 0 !important; margin-bottom: 2px !important; }
        .mmsp-ranking-print-root table.mmsp-ranking-table { min-width: 0; font-size: 8pt; border-collapse: collapse; }
        .mmsp-ranking-print-root .mmsp-ranking-reason { margin-top: 2px; font-size: 7pt; font-weight: 600; }
        .mmsp-ranking-print-root table.mmsp-ranking-table th, .mmsp-ranking-print-root table.mmsp-ranking-table td { border: 1px solid #000 !important; padding: 3px 4px !important; font-size: 8pt !important; background: transparent !important; color: #000 !important; }
        .mmsp-ranking-print-root .ranking-badge { background: transparent !important; color: #000 !important; border: 1px solid #000; width: 22px; height: 22px; line-height: 22px; font-size: 8pt; }
        .mmsp-ranking-print-root .score-badge { background: transparent !important; color: #000 !important; border: none; padding: 0; font-size: 8pt; }
        .mmsp-ranking-table-wrap { overflow: visible; }
        .mmsp-ranking-print-root table.mmsp-ranking-table th:first-child, .mmsp-ranking-print-root table.mmsp-ranking-table td:first-child { position: static; width: auto; min-width: 0; background: transparent; }
    }
</style>
<script>
    window.printMmspRanking = function (button) {
        var root = button && typeof button.closest === 'function' ? button.closest('.mmsp-ranking-print-root') : null;
        if (!root) { return; }
        var cleaned = false;
        var done = function () {
            if (cleaned) { return; }
            cleaned = true;
            document.body.classList.remove('mmsp-ranking-print');
            root.classList.remove('mmsp-ranking-print-target');
            window.removeEventListener('afterprint', done);
        };
        window.addEventListener('afterprint', done);
        document.body.classList.add('mmsp-ranking-print');
        root.classList.add('mmsp-ranking-print-target');
        window.print();
    };
</script>
<div class="admin-page" style="background: #f9fafb; min-height: 100vh; padding: 24px 0;">
<div class="container mx-auto px-4">
    <div class="mmsp-ranking-print-root" data-testid="mmsp-ranking-archive">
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
            <h1 class="obrazac-naslov-prijava">RANG LISTA PLANOVA ULAGANJA</h1>
            <p class="obrazac-podnaslov">{{ $competition->title }}</p>
        </div>

        @if(! $hasSavedRanking && $applications->isEmpty())
            <p data-testid="archived-ranking-missing" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::MISSING_RANKING_MESSAGE }}</p>
        @else
            <div class="mmsp-ranking-list-card">
                <h2>{{ $confirmed ? 'Konačna rang-lista' : ($hasSavedRanking ? 'Sačuvana rang-lista' : 'Djelimično sačuvani podaci') }}</h2>
                @if($hasSavedRanking)
                    <p class="mmsp-ranking-intro" style="color: #4b5563; margin-bottom: 16px;">Planovi ispod 30 bodova ostaju na listi i ne mogu biti podržani. Isti rang znači stvarno jednak konačni rezultat; redoslijed unutar istog ranga je tehnički i ne daje prednost.</p>
                @endif
                @unless($confirmed)
                    <p data-testid="archived-ranking-partial" style="color: #92400e; font-weight: 600;">{{ \App\Http\Controllers\Admin\ArchivedCompetitionRankingController::PARTIAL_RANKING_MESSAGE }}</p>
                @endunless
                @foreach(['above' => $above, 'below' => $below] as $band => $rows)
                    @if($rows->isNotEmpty())
                        @if($band === 'below')
                            <div class="below-minimum-section" style="margin-top: 48px; padding-top: 32px; border-top: 4px solid #374151;">
                                <div class="below-minimum-heading" style="background: #374151; color: #fff; padding: 14px 24px; margin-top: -32px; margin-bottom: 24px; border-radius: 8px; font-weight: 700; font-size: 16px; text-align: center;">——— Ispod praga od 30 bodova ———</div>
                                <h3 style="font-size: 16px; font-weight: 600; color: #6b7280; margin-bottom: 16px;">Planovi sa manje od 30 bodova</h3>
                        @endif
                        <div class="mmsp-ranking-table-wrap{{ $band === 'below' ? ' is-below' : '' }}">
                            <table class="mmsp-ranking-table">
                                <colgroup>
                                    <col class="mmsp-col-pos">
                                    <col class="mmsp-col-subsidy">
                                    <col class="mmsp-col-applicant">
                                    <col class="mmsp-col-score">
                                    <col class="mmsp-col-needed">
                                    <col class="mmsp-col-approved">
                                    <col class="mmsp-col-decision">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Poz.</th>
                                        <th>Vrsta subvencije</th>
                                        <th>Podnosilac</th>
                                        <th style="text-align: center;">Ocjena</th>
                                        <th style="text-align: right;">Potrebna sredstva</th>
                                        <th style="text-align: right;">Odobrena sredstva</th>
                                        <th style="text-align: center;">Odluka</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $application)
                                        @php $outcome = $outcomes->get((int) $application->id); @endphp
                                        <tr data-testid="archived-ranking-row" @if($band === 'below') style="background: #f9fafb;" @endif>
                                            <td><span class="ranking-badge">{{ $application->ranking_position }}</span></td>
                                            <td>{{ $subsidy($application) }}</td>
                                            <td>{{ $applicantName($application) }}</td>
                                            <td style="text-align: center;">
                                                @if($storedScore($application) === null)
                                                    —
                                                @else
                                                    <span class="score-badge {{ $band === 'below' ? 'score-low' : $scoreClass($application) }}">{{ number_format((float) $storedScore($application), 2) }} / 50</span>
                                                @endif
                                            </td>
                                            <td style="text-align: right;">{{ $needed($application) }}</td>
                                            <td style="text-align: right;">
                                                @if($outcome?->isSupport())
                                                    <strong>{{ $money($outcome->approved_amount) }}</strong>
                                                @else
                                                    <span style="color: #6b7280;">—</span>
                                                @endif
                                            </td>
                                            <td style="text-align: center;">
                                                @if($outcome)
                                                    <span class="score-badge {{ $outcome->isSupport() ? 'score-high' : 'score-low' }}">{{ $outcome->isSupport() ? 'Podržava' : 'Odbija' }}</span>
                                                    @if($reasonText($outcome))<span class="mmsp-ranking-reason">{{ $reasonText($outcome) }}</span>@endif
                                                @else
                                                    <span style="color: #6b7280;">nije sačuvana</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($band === 'below')
                            </div>
                        @endif
                    @endif
                @endforeach
                @if($unscored->isNotEmpty() || $unranked->isNotEmpty())
                    <h3 data-testid="archived-ranking-unscored">Djelimično sačuvani podaci</h3>
                    <div class="mmsp-ranking-table-wrap">
                        <table class="mmsp-ranking-table">
                            <thead>
                                <tr>
                                    <th>Poz.</th>
                                    <th>Vrsta subvencije</th>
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
                                        <td>{{ $subsidy($application) }}</td>
                                        <td>{{ $applicantName($application) }}</td>
                                        <td>{{ $storedScore($application) === null ? '—' : number_format((float) $storedScore($application), 2).' / 50' }}</td>
                                        <td>{{ $outcome ? ($outcome->isSupport() ? 'Podržava' : 'Odbija') : 'nije sačuvana' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @php
                    $conclusionApplications = $applications->filter(fn ($application) => $outcomes->has((int) $application->id));
                @endphp
                @if($conclusionApplications->isNotEmpty())
                    <div class="mmsp-ranking-conclusions">
                        <h2>Zaključak komisije i obrazloženje</h2>
                        @foreach($conclusionApplications as $application)
                            @php $outcome = $outcomes->get((int) $application->id); @endphp
                            <div class="mmsp-ranking-conclusion">
                                <table class="mmsp-conclusion-table">
                                    <tbody>
                                        <tr class="mmsp-conclusion-name"><th colspan="2">{{ $applicantName($application) }}</th></tr>
                                        <tr><th>Vrsta subvencije</th><td>{{ $subsidy($application) }}</td></tr>
                                        <tr><th>Pozicija</th><td>{{ $application->ranking_position !== null ? '#'.$application->ranking_position : '—' }}</td></tr>
                                        <tr><th>Ocjena</th><td>{{ $storedScore($application) === null ? '—' : number_format((float) $storedScore($application), 2).' / 50' }}</td></tr>
                                        <tr><th>Zaključak</th><td>{{ $outcome->isSupport() ? 'Podržava' : 'Odbija' }}</td></tr>
                                        @if($reasonText($outcome))
                                            <tr><th>Razlog odbijanja</th><td>{{ $reasonText($outcome) }}</td></tr>
                                        @endif
                                        <tr><th>Iznos odobrenih sredstava</th><td>{{ $outcome->isSupport() ? $money($outcome->approved_amount) : '—' }}</td></tr>
                                        @if($authorLine($outcome))
                                            <tr><th>Unio / Datum</th><td>{{ $authorLine($outcome) }}</td></tr>
                                        @endif
                                        @if(filled($outcome->justification))
                                            <tr><th>Obrazloženje</th><td style="white-space: pre-wrap;">{{ $outcome->justification }}</td></tr>
                                        @endif
                                        @if(filled($outcome->remarks))
                                            <tr><th>Napomene i mišljenja</th><td style="white-space: pre-wrap;">{{ $outcome->remarks }}</td></tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            @if($confirmed && $signatories->isNotEmpty())
                <div class="info-card mmsp-ranking-signatures" id="signature-block" data-testid="archived-ranking-signatures" style="padding: 16px 24px;">
                    <h2>Potpis komisije</h2>
                    <div style="margin-top: 16px; font-size: 13px; line-height: 1.5;">
                        <p style="margin-bottom: 14px;">Kotor, _______________ god.</p>
                        @php $clanNum = 0; @endphp
                        @foreach($signatories as $member)
                            <div style="margin-bottom: 6px;">
                                <div style="font-weight: 600; color: #374151;">{{ $member->position === 'predsjednik' ? 'Predsjednik Komisije' : 'Član '.(++$clanNum) }}</div>
                                <div style="margin: 2px 0 0 0;">{{ $member->name }}</div>
                                <div style="width: 200px; border-bottom: 1px solid #111; min-height: 1px; margin-top: 8px;"></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @if($canPrint)
                <div class="mmsp-ranking-no-print no-print" style="margin: 24px 0 8px 0; text-align: center;">
                    <button type="button" onclick="printMmspRanking(this);" class="mmsp-ranking-print-btn" data-testid="archived-ranking-print">Štampaj rang-listu</button>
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
