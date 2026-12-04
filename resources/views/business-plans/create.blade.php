@extends('layouts.app')

@section('content')
@include('partials.obrazac-form-styles')
<style>
    /* M2/Obrazac 2 page-specific: chapter page breaks + fill-in print tables. */
    .obrazac-form-page .info-box {
        background: #f0f9ff;
        border-left: 4px solid var(--primary);
        padding: 16px;
        border-radius: 8px;
        margin: 16px 0;
        font-size: 14px;
        color: var(--obrazac-label);
    }
    .obrazac-form-page .finances-notice-box {
        background: #fffbeb;
        border: 1px solid #f59e0b;
        border-left: 4px solid #f59e0b;
        padding: 16px 20px;
        border-radius: 8px;
        margin: 20px 0 16px;
        font-size: 14px;
        color: var(--obrazac-label);
        line-height: 1.6;
    }
    .obrazac-form-page .finances-notice-box h3 {
        margin: 0 0 12px;
        font-size: 15px;
        font-weight: 700;
        color: #92400e;
    }
    .obrazac-form-page .finances-notice-box ol {
        margin: 0;
        padding-left: 20px;
    }
    .obrazac-form-page .finances-notice-box li {
        margin-bottom: 12px;
    }
    .obrazac-form-page .finances-notice-box li:last-child {
        margin-bottom: 0;
    }
    .obrazac-form-page .finances-notice-confirm {
        margin: 16px 0 20px;
        padding: 14px 16px;
        background: var(--obrazac-page-bg);
        border: 1px solid var(--obrazac-border);
        border-radius: 8px;
    }
    .obrazac-form-page .finances-notice-confirm label {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        cursor: pointer;
        font-weight: 600;
        color: var(--obrazac-text);
        margin: 0;
    }
    .obrazac-form-page .finances-notice-confirm input[type="checkbox"] {
        margin-top: 3px;
        width: 18px;
        height: 18px;
        flex-shrink: 0;
    }
    .obrazac-form-page .finances-notice-confirm.has-error {
        border-color: var(--obrazac-danger);
        background: #fef2f2;
    }
    .obrazac-form-page .finances-after-notice.locked {
        opacity: 0.55;
        pointer-events: none;
        user-select: none;
    }
    .obrazac-form-page .bp-back-to-application {
        margin: 0 0 16px;
    }
    .obrazac-form-page .bp-back-to-application a {
        color: var(--primary);
        font-weight: 600;
        text-decoration: none;
        font-size: 14px;
    }
    .obrazac-form-page .bp-back-to-application a:hover {
        text-decoration: underline;
    }
    /* PM/M2 print chrome only — Broj left alignment comes from shared obrazac-form styles. */
    .obrazac-zaglavlje-pm .obrazac-zaglavlje-top {
        margin-bottom: 16px;
    }
    .obrazac-zaglavlje-pm .obrazac-broj-i-naslov {
        justify-content: space-between; /* never flex-end — packs Broj to the right */
    }
    /* Screen: hide print mirrors (Biznis mladih M2 only). */
    .pm-business-plan-print .print-multiline-value {
        display: none;
    }
    /* Descriptive columns stay wide; numeric columns stay narrow. Žensko is not .pm-business-plan-print. */
    .pm-business-plan-print #productsServicesTable,
    .pm-business-plan-print #targetCustomersTable,
    .pm-business-plan-print #salesLocationsTable,
    .pm-business-plan-print #pricingTable,
    .pm-business-plan-print #revenueShareTable,
    .pm-business-plan-print #businessHistoryTable,
    .pm-business-plan-print #jobScheduleTable,
    .pm-business-plan-print #riskMatrixTable,
    .pm-business-plan-print #employmentStructureTable {
        table-layout: fixed;
    }
    .pm-business-plan-print #productsServicesTable th:nth-child(1),
    .pm-business-plan-print #targetCustomersTable th:nth-child(1),
    .pm-business-plan-print #salesLocationsTable th:nth-child(1) { width: 28%; }
    .pm-business-plan-print #pricingTable th:nth-child(1),
    .pm-business-plan-print #revenueShareTable th:nth-child(1) { width: 68%; }
    .pm-business-plan-print #pricingTable th:nth-child(2),
    .pm-business-plan-print #revenueShareTable th:nth-child(2) { width: 22%; }
    .pm-business-plan-print #businessHistoryTable th:nth-child(1) { width: 12%; }
    .pm-business-plan-print #businessHistoryTable th:nth-child(2) { width: 16%; }
    .pm-business-plan-print #businessHistoryTable th:nth-child(3) { width: 16%; }
    .pm-business-plan-print #jobScheduleTable th:nth-child(1) { width: 22%; }
    .pm-business-plan-print #riskMatrixTable th:nth-child(1) { width: 18%; }
    .pm-business-plan-print #employmentStructureTable th:nth-child(1) { width: 16%; }
    .pm-business-plan-print #employmentStructureTable th:nth-child(2) { width: 18%; }

    @media print {
        @page {
            size: A4;
            margin: 12mm 10mm;
        }

        .obrazac-form-page button,
        .obrazac-form-page .btn-primary,
        .obrazac-form-page .btn-secondary,
        .obrazac-form-page a[href] {
            display: none !important;
        }

        .business-plan-page {
            background: #fff;
            padding: 0;
            min-height: 0;
        }
        .business-plan-page .container {
            padding: 0;
            max-width: 100%;
        }

        .obrazac-zaglavlje:not(.obrazac-zaglavlje-pm) {
            box-shadow: none;
            border: none !important;
            border-radius: 0;
            padding: 0 0 8px 0;
            margin-bottom: 8px;
        }
        .obrazac-zaglavlje-pm {
            box-shadow: none;
            border: 1px solid #ccc;
            margin-bottom: 12px;
            padding: 12px 16px;
        }
        .obrazac-grb img { height: 2cm; }
        .obrazac-zaglavlje:not(.obrazac-zaglavlje-pm) .obrazac-broj-i-naslov {
            border-top: none !important;
            padding-top: 6px;
        }
        .obrazac-zaglavlje-pm .obrazac-org,
        .obrazac-zaglavlje-pm .obrazac-contact {
            font-size: 11.7px;
        }
        .obrazac-zaglavlje-pm .obrazac-broj-prijave,
        .obrazac-zaglavlje-pm .obrazac-1a-1b {
            font-size: 12.6px;
        }
        .obrazac-zaglavlje-pm .obrazac-naslov-prijava {
            font-size: 19.8px;
        }

        .form-card {
            background: transparent;
            box-shadow: none;
            border: none;
            border-radius: 0;
            padding: 0;
            margin-bottom: 10px;
        }
        .obrazac-form-page .form-card {
            page-break-before: always;
            break-before: page;
        }
        .obrazac-form-page .form-card:first-of-type {
            page-break-before: auto;
            break-before: auto;
        }
        /*
         * LJUDI + RIZICI share one chapter after FINANSIJE.
         * Use a single break-after on FINANSIJE (not break-before on LJUDI / wrapper):
         * Chromium otherwise inserts a blank page when both sides force a break.
         */
        .obrazac-form-page .form-card.print-break-after {
            page-break-after: always;
            break-after: page;
            margin-bottom: 0 !important;
        }
        .obrazac-form-page .print-chapter-group {
            page-break-before: auto;
            break-before: auto;
        }
        .obrazac-form-page .print-chapter-group > .form-card {
            page-break-before: auto !important;
            break-before: auto !important;
        }

        .obrazac-form-page .form-section {
            margin-bottom: 14px;
        }
        .obrazac-form-page .form-section h2 {
            border-bottom: 1px solid var(--obrazac-border);
            padding-bottom: 4px;
            margin-bottom: 8px;
            font-size: 12pt;
            page-break-after: avoid;
            break-after: avoid;
        }
        .obrazac-form-page .form-group {
            page-break-inside: avoid;
            break-inside: avoid-page;
        }
        .obrazac-form-page .dynamic-table,
        .obrazac-form-page .form-group:has(.dynamic-table) {
            page-break-inside: auto;
            break-inside: auto;
        }

        /*
         * Biznis mladih (M2) only — expand multiline fields for print/PDF.
         * Scoped via .pm-business-plan-print so Žensko Obrazac 2 is unchanged.
         * Ancestors that used break-inside:avoid (including groups that only
         * wrap a table) must be allowed to split, or long cells never leave the page.
         */
        .pm-business-plan-print .form-card,
        .pm-business-plan-print .form-section,
        .pm-business-plan-print .container,
        .pm-business-plan-print .form-group:has(textarea),
        .pm-business-plan-print .form-group:has(.print-multiline-value),
        .pm-business-plan-print .form-group:has(.dynamic-table) {
            overflow: visible !important;
            height: auto !important;
            max-height: none !important;
            page-break-inside: auto !important;
            break-inside: auto !important;
        }
        .pm-business-plan-print .form-group:has(textarea) > .form-label,
        .pm-business-plan-print .form-group:has(.print-multiline-value) > .form-label,
        .pm-business-plan-print .form-group:has(.dynamic-table) > .form-label {
            page-break-after: avoid;
            break-after: avoid;
        }
        .pm-business-plan-print textarea.form-control {
            display: none !important;
        }
        .pm-business-plan-print .print-multiline-value {
            display: block !important;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            word-break: break-word;
            box-sizing: border-box;
            width: 100%;
            max-width: 100%;
            min-height: 2.5em;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            border: 1px solid var(--obrazac-input-border) !important;
            background: #fff !important;
            padding: 6px 8px !important;
            margin-top: 2px;
            font-size: 10pt;
            line-height: 1.45;
            color: var(--obrazac-text) !important;
            page-break-inside: auto;
            break-inside: auto;
        }
        .pm-business-plan-print .print-multiline-value.is-empty {
            display: none !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
        }
        .pm-business-plan-print .dynamic-table .print-multiline-value {
            border: none !important;
            padding: 1px 0 !important;
            margin-top: 0;
            min-height: 0;
            font-size: 9pt;
        }
        /*
         * Keep every M2 table as a table. Long text stays in its cell and wraps.
         * Do not set tr/td to display:block — that stacks columns into a list.
         */
        .pm-business-plan-print .dynamic-table {
            display: table !important;
            width: 100% !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            break-inside: auto;
            page-break-inside: auto;
        }
        .pm-business-plan-print .dynamic-table thead {
            display: table-header-group !important;
        }
        .pm-business-plan-print .dynamic-table tbody {
            display: table-row-group !important;
        }
        .pm-business-plan-print .dynamic-table tfoot {
            display: table-footer-group !important;
        }
        .pm-business-plan-print .dynamic-table tr {
            display: table-row !important;
            height: auto !important;
            max-height: none !important;
            break-inside: auto;
            page-break-inside: auto;
        }
        .pm-business-plan-print .dynamic-table th,
        .pm-business-plan-print .dynamic-table td {
            display: table-cell !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            vertical-align: top;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .obrazac-form-page .section-number {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
            border-radius: 0;
            width: auto;
            height: auto;
            line-height: 1.2;
            padding: 0 5px;
            font-size: 11pt;
        }

        .obrazac-form-page .form-control,
        .obrazac-form-page .dynamic-table input,
        .obrazac-form-page .dynamic-table textarea {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            padding: 1px 0 !important;
            font-size: 10pt;
            color: var(--obrazac-text) !important;
            min-height: 0 !important;
        }
        .obrazac-form-page .form-group > textarea.form-control,
        .obrazac-form-page .form-group .form-group > textarea.form-control {
            border: 1px solid var(--obrazac-input-border) !important;
            background: #fff !important;
            padding: 6px 8px !important;
            min-height: 5em;
            margin-top: 2px;
            color: var(--obrazac-text) !important;
        }
        .obrazac-form-page .form-group > textarea.form-control[rows="1"],
        .obrazac-form-page .form-group > textarea.form-control[rows="2"],
        .obrazac-form-page .form-group .form-group > textarea.form-control[rows="1"],
        .obrazac-form-page .form-group .form-group > textarea.form-control[rows="2"] {
            min-height: 2.5em;
        }
        .obrazac-form-page .form-group > textarea.form-control[rows="6"],
        .obrazac-form-page .form-group .form-group > textarea.form-control[rows="6"] {
            min-height: 8em;
        }

        .obrazac-form-page .info-box,
        .obrazac-form-page .finances-notice-box,
        .obrazac-form-page .alert {
            background: transparent !important;
            border: none !important;
            border-left: none !important;
            box-shadow: none !important;
            padding: 4px 0 !important;
            margin: 6px 0 !important;
            color: var(--obrazac-label) !important;
        }
        .obrazac-form-page .finances-notice-box h3 {
            color: var(--obrazac-label);
            font-size: 10pt;
        }
        .obrazac-form-page .finances-notice-confirm {
            display: none !important;
        }
        .obrazac-form-page .finances-after-notice.locked {
            opacity: 1 !important;
            pointer-events: auto !important;
        }

        .obrazac-form-page .dynamic-table {
            font-size: 9pt;
            margin: 8px 0;
        }
        .obrazac-form-page .dynamic-table th,
        .obrazac-form-page .dynamic-table td {
            border: 1px solid var(--obrazac-border) !important;
            padding: 3px 5px;
            background: transparent !important;
        }
        .obrazac-form-page .dynamic-table th {
            font-weight: bold;
            color: var(--obrazac-label);
        }
        .obrazac-form-page .dynamic-table input,
        .obrazac-form-page .dynamic-table textarea {
            font-size: 9pt;
            color: var(--obrazac-text) !important;
        }
        .obrazac-form-page .dynamic-table td:last-child:has(button),
        .obrazac-form-page .dynamic-table th:last-child:empty {
            display: none !important;
        }
    }
</style>

@php
    $isPmBusinessPlan = $application->competition?->type === 'omladinsko';
@endphp
<div class="business-plan-page obrazac-form-page{{ $isPmBusinessPlan ? ' pm-business-plan-print' : '' }}"
     @if($isPmBusinessPlan) data-print-expand-multiline="1" @endif>

    <div class="container mx-auto px-4">
        @php
            $businessPlanFormTitle = $isPmBusinessPlan ? 'Obrazac M2' : 'Obrazac 2';
            $upBroj = $application->competition?->upNumber?->number ?? '—';
            $redniBroj = $application->redni_broj ?? '—';
            $brojPrijave = $upBroj.'/'.$redniBroj;
        @endphp
        {{-- Shared zaglavlje for both programmes; Broj prijave only on omladinsko (M2). Do not assume zensko ↔ omladinsko stay in sync without checking both. --}}
        @include('partials.obrazac-zaglavlje', [
            'obrazacLabel' => $businessPlanFormTitle,
            'obrazacTitle' => 'FORMA ZA BIZNIS PLAN',
            'brojPrijave' => $isPmBusinessPlan ? $brojPrijave : null,
            'zaglavljeClass' => $isPmBusinessPlan ? 'obrazac-zaglavlje-pm' : null,
        ])

        @php
            $applicationReviewUrl = $applicationReviewUrl ?? (
                auth()->id() === $application->user_id
                    ? route('applications.show', $application)
                    : route('admin.applications.show', $application)
            );
        @endphp
        <p class="no-print bp-back-to-application">
            <a href="{{ $applicationReviewUrl }}">← Nazad na pregled prijave</a>
        </p>

        @if(session('success'))
            <div class="alert alert-info no-print">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger no-print" style="margin-bottom: 24px; padding: 16px; background: #fee2e2; border: 1px solid #f87171; border-radius: 8px; color: #991b1b;">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger no-print" id="bpErrorSummary" style="margin-bottom: 24px; padding: 16px; background: #fee2e2; border: 1px solid #f87171; border-radius: 8px; color: #991b1b;">
                <strong>Biznis plan nije sačuvan. Ispravite sljedeće greške:</strong>
                <ul style="margin: 8px 0 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $readOnly = $readOnly ?? false;
            $isOmladinsko = $application->competition?->type === 'omladinsko';
            $isZensko = $application->competition?->type === 'zensko';
            $businessPlanTableFields = [
                'products_services_table',
                'target_customers',
                'sales_locations',
                'pricing_table',
                'revenue_share_table',
                'employment_structure',
                'business_history',
                'suppliers_table',
                'funding_sources_table',
                'revenue_projection',
                'expense_projection',
                'job_schedule',
                'risk_matrix',
            ];
            $renderedTableFields = [];
            if ($businessPlan) {
                foreach ($businessPlanTableFields as $tableField) {
                    $tableValue = $businessPlan->{$tableField};
                    if (is_array($tableValue) && count($tableValue) > 0) {
                        $renderedTableFields[] = $tableField;
                    }
                }
            }
        @endphp

        @if($readOnly)
            <div class="alert alert-info no-print" style="margin-bottom: 24px; padding: 16px; background: #fef3c7; border: 1px solid #fbbf24; border-radius: 8px; color: #92400e;">
                <strong>Pregled prijave:</strong> Ovo je pregled Biznis plana, ne možete mijenjati podatke.
            </div>
        @endif

        <form method="POST" action="{{ $readOnly ? '#' : route('applications.business-plan.store', $application) }}" id="businessPlanForm" @if($readOnly) onsubmit="event.preventDefault(); return false;" @endif>
            @csrf
            @foreach($renderedTableFields as $renderedTableField)
                <input type="hidden" name="rendered_tables[]" value="{{ $renderedTableField }}">
            @endforeach

            <!-- I. OSNOVNI PODACI -->
            <div class="form-card">
                <div class="form-section">
                    <h2>
                        <span class="section-number">I</span>
                        OSNOVNI PODACI
                    </h2>
                    
                    <div class="form-group">
                        <label class="form-label">
                            1. Naziv biznis ideje: <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="business_idea_name" 
                            class="form-control @error('business_idea_name') error @enderror"
                            value="{{ old('business_idea_name', $businessPlan->business_idea_name ?? $application->business_plan_name ?? '') }}"
                            required
                            maxlength="255"
                        >
                        @error('business_idea_name')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            2. Podaci o {{ $isOmladinsko ? 'podnosiocu' : 'podnositeljki' }} biznis plana: <span class="required">*</span>
                        </label>
                        <div class="form-row" style="grid-template-columns: repeat(3, 1fr);">
                            <div class="form-group">
                                <label class="form-label">Ime i prezime:</label>
                                <input type="text" name="applicant_name" class="form-control @error('applicant_name') error @enderror" value="{{ old('applicant_name', $businessPlan->applicant_name ?? ($defaultData['applicant_name'] ?? '')) }}" required>
                                @error('applicant_name')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label class="form-label">JMBG:</label>
                                <input type="text" name="applicant_jmbg" class="form-control @error('applicant_jmbg') error @enderror" value="{{ old('applicant_jmbg', $defaultData['applicant_jmbg'] ?? '') }}" required>
                                @error('applicant_jmbg')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label class="form-label">Adresa:</label>
                                <input type="text" name="applicant_address" class="form-control @error('applicant_address') error @enderror" value="{{ old('applicant_address', $businessPlan->applicant_address ?? ($defaultData['applicant_address'] ?? '')) }}" required>
                                @error('applicant_address')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Kontakt telefon:</label>
                                <input type="text" name="applicant_phone" class="form-control @error('applicant_phone') error @enderror" value="{{ old('applicant_phone', $businessPlan->applicant_phone ?? ($defaultData['applicant_phone'] ?? '')) }}" required>
                                @error('applicant_phone')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label class="form-label">E-mail:</label>
                                <input type="email" name="applicant_email" class="form-control @error('applicant_email') error @enderror" value="{{ old('applicant_email', $businessPlan->applicant_email ?? ($defaultData['applicant_email'] ?? '')) }}" required>
                                @error('applicant_email')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            3. Da li imate registrovan biznis? <span class="required">*</span>
                        </label>
                        <div class="radio-group">
                            <div class="radio-option">
                                <input type="radio" name="has_registered_business_display" value="1" id="has_business_yes" {{ (bool) ($application->is_registered ?? false) ? 'checked' : '' }} disabled>
                                <label for="has_business_yes">Da</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="has_registered_business_display" value="0" id="has_business_no" {{ ! (bool) ($application->is_registered ?? false) ? 'checked' : '' }} disabled>
                                <label for="has_business_no">Ne</label>
                            </div>
                        </div>
                        <input type="hidden" name="has_registered_business" value="{{ (bool) ($application->is_registered ?? false) ? '1' : '0' }}">
                        <div id="napomenaNemaRegistraciju" class="info-box conditional-field {{ ! (bool) ($application->is_registered ?? false) ? 'show' : '' }}">
                            <strong>Napomena:</strong>
                            @if($isOmladinsko)
                                Ukoliko podnosilac prijave u trenutku podnošenja prijave nema registrovanu djelatnost, a sredstva mu budu odobrena, dužan je da prije zaključenja ugovora o dodjeli sredstava izvrši registraciju preduzetnika, odnosno osnuje i registruje privredno društvo, u skladu sa oblikom obavljanja djelatnosti navedenim u prijavi, i dostavi dokaz o registraciji kod nadležnog organa, dokaz o poreskoj registraciji i dokaz o otvorenom poslovnom računu.
                            @else
                                Ukoliko podnositeljka prijave u trenutku podnošenja prijave nema registrovanu djelatnost, a sredstva joj budu odobrena, dužna je da prije zaključenja ugovora o dodjeli sredstava izvrši registraciju preduzetnice, odnosno osnuje i registruje privredno društvo, u skladu sa oblikom obavljanja djelatnosti navedenim u prijavi, i dostavi dokaz o registraciji kod nadležnog organa, dokaz o poreskoj registraciji i dokaz o otvorenom poslovnom računu.
                            @endif
                        </div>
                    </div>

                    <div id="registeredBusinessFields" class="conditional-field {{ (bool) ($application->is_registered ?? false) ? 'show' : '' }}">
                        <div class="form-group">
                            <label class="form-label">
                                4. Podaci o registrovanoj djelatnosti:
                            </label>
                            <div class="form-group">
                                <label class="form-label">Oblik registracije:</label>
                                <input type="text" name="registration_form" id="registration_form" class="form-control" value="{{ old('registration_form', $businessPlan->registration_form ?? ($defaultData['registration_form'] ?? '')) }}" placeholder="Preduzetnik / DOO / itd.">
                            </div>
                            <div class="form-group">
                                <label class="form-label" id="company_name_label">Ime i prezime preduzetnice i trgovački naziv za oblik registracije ‘Preduzetnik’, odnosno naziv privrednog društva:</label>
                                <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $businessPlan->company_name ?? '') }}">
                                @if($isPmBusinessPlan && app(\App\Services\Competitions\PmRegisteredDooName::class)->isRegisteredDoo($application))
                                    @if($application->status === 'draft')
                                        @php
$pmCanonicalCompanyName = app(\App\Services\Competitions\PmRegisteredDooName::class)->comparisonName($application);
@endphp
                                        <p data-testid="pm-canonical-company-name">Naziv firme iz profila za poredjenje: <strong>{{ $pmCanonicalCompanyName ?? 'Naziv nije dostupan; provjerite profil.' }}</strong></p>
                                        <p>Naziv iz M2 mora odgovarati nazivu iz profila prije konacne predaje. Nijedan naziv se ne mijenja automatski.</p>
                                        <a href="{{ route('profile.edit') }}">Provjerite ili ispravite naziv u profilu</a>
                                    @else
                                        <p>Sacuvani naziv drustva: {{ $businessPlan?->company_name ?? 'Istorijski naziv nije evidentiran.' }}</p>
                                    @endif
                                    @error('company_name')<div class="form-error">{{ $message }}</div>@enderror
                                @endif
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">PIB:</label>
                                    <input type="text" name="pib" id="pib" class="form-control @error('pib') error @enderror" value="{{ old('pib', filled($businessPlan->pib ?? null) ? $businessPlan->pib : ($resolvedPib ?? ($defaultData['pib'] ?? ''))) }}" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" placeholder="8 cifara" data-application-pib="{{ $resolvedPib ?? ($application->pib ?? '') }}">
                                    @if(!empty($resolvedPib))
                                        <div class="form-text">Preuzeto iz Obrasca 1a/1b.</div>
                                    @endif
                                    @error('pib')
                                        <div class="error-message">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Broj PDV registracije (ukoliko ste PDV obveznik):</label>
                                    <input type="text" name="vat_number" class="form-control" value="{{ old('vat_number', $businessPlan->vat_number ?? ($defaultData['vat_number'] ?? '')) }}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Adresa/sjedište:</label>
                                <textarea name="company_address" class="form-control @error('company_address') error @enderror" rows="1" style="min-height: 40px;">{{ old('company_address', $businessPlan->company_address ?? '') }}</textarea>
                                @error('company_address')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Kontakt telefon:</label>
                                    <input type="text" name="company_phone" class="form-control" value="{{ old('company_phone', $businessPlan->company_phone ?? '') }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">E-mail:</label>
                                    <input type="email" name="company_email" class="form-control" value="{{ old('company_email', $businessPlan->company_email ?? '') }}">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Website:</label>
                                    <input type="text" name="company_website" class="form-control" value="{{ old('company_website', $businessPlan->company_website ?? ($defaultData['company_website'] ?? '')) }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Broj žiro računa i naziv banke:</label>
                                    <input type="text" name="bank_account" class="form-control" value="{{ old('bank_account', $businessPlan->bank_account ?? ($defaultData['bank_account'] ?? '')) }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            5. Rezime (ukratko opišite ideju, proširite tabelu koliko je potrebno):@if($isOmladinsko || $isZensko) <span class="required">*</span>@endif
                        </label>
                        <textarea 
                            name="summary" 
                            class="form-control @error('summary') error @enderror"
                            rows="6"
                        >{{ old('summary', $businessPlan->summary ?? '') }}</textarea>
                        @error('summary')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- II. MARKETING -->
            <div class="form-card">
                <div class="form-section">
                    <h2>
                        <span class="section-number">II</span>
                        MARKETING
                    </h2>
                    
                    <div class="form-group">
                        <label class="form-label">
                            PROIZVOD/USLUGA
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                6. Navedite sve postojeće/planirane proizvode/usluge. (Proširite tabelu koliko je potrebno.)
                            </label>
                            <table class="dynamic-table" id="productsServicesTable">
                                <thead>
                                    <tr>
                                        <th>Proizvod/usluga</th>
                                        <th>Opis i karakteristike</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="productsServicesTableBody">
                                    @php
                                        // Osiguraj da se učitaju svi podaci iz baze
                                        $productsServices = old('products_services_table');
                                        if ($productsServices === null && isset($businessPlan) && $businessPlan->products_services_table) {
                                            $productsServices = $businessPlan->products_services_table;
                                        }
                                        if (empty($productsServices)) {
                                            $productsServices = [['product' => '', 'description' => '']];
                                        }
                                        // Osiguraj da je array
                                        if (!is_array($productsServices)) {
                                            $productsServices = [['product' => '', 'description' => '']];
                                        }
                                    @endphp
                                    @foreach($productsServices as $index => $item)
                                        <tr>
                                            <td><input type="text" name="products_services_table[{{ $index }}][product]" class="form-control" value="{{ $item['product'] ?? '' }}"></td>
                                            <td><textarea name="products_services_table[{{ $index }}][description]" class="form-control" rows="2">{{ $item['description'] ?? '' }}</textarea></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('productsServicesTableBody', ['product', 'description'])">+ Dodaj red</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            7. Realizacijom moje biznis ideje (označite odgovarajuću kolonu):
                        </label>
                        <div class="radio-group">
                            <div class="radio-option">
                                <input type="radio" name="realization_type" value="stvori_novi" id="realization_new" {{ old('realization_type', $businessPlan->realization_type ?? '') === 'stvori_novi' ? 'checked' : '' }}>
                                <label for="realization_new">Stvoriću novi proizvod/uslugu</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="realization_type" value="unaprijedi" id="realization_improve" {{ old('realization_type', $businessPlan->realization_type ?? '') === 'unaprijedi' ? 'checked' : '' }}>
                                <label for="realization_improve">Unaprijediću postojeći proizvod/postojeću uslugu</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="realization_type" value="uveca_obim" id="realization_volume" {{ old('realization_type', $businessPlan->realization_type ?? '') === 'uveca_obim' ? 'checked' : '' }}>
                                <label for="realization_volume">Neće nastati novi proizvod/usluga, ali će se uvećati obim poslovanja</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="realization_type" value="nista_se_nece_promijeniti" id="realization_nothing" {{ old('realization_type', $businessPlan->realization_type ?? '') === 'nista_se_nece_promijeniti' ? 'checked' : '' }}>
                                <label for="realization_nothing">Ništa se neće promijeniti u odnosu na sadašnje stanje</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="realization_type" value="nista_od_navedenog" id="realization_none" {{ old('realization_type', $businessPlan->realization_type ?? '') === 'nista_od_navedenog' ? 'checked' : '' }}>
                                <label for="realization_none">{{ $isOmladinsko ? 'Drugo' : 'Ništa od navedenog' }}</label>
                            </div>
                        </div>
                        @if($isOmladinsko)
                            <div class="form-group" style="margin-top: 12px;">
                                <label class="form-label" for="realization_other_text">
                                    Ako je izabrano „Drugo“, unesite objašnjenje:
                                    <span id="realizationOtherRequiredMark" hidden> <span class="required">*</span> Obavezno za konačno podnošenje.</span>
                                </label>
                                <textarea name="realization_other_text" id="realization_other_text" class="form-control @error('realization_other_text') error @enderror" rows="3">{{ old('realization_other_text', $businessPlan->product_service ?? '') }}</textarea>
                                @error('realization_other_text')
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                            <script>
                                (function () {
                                    const mark = document.getElementById('realizationOtherRequiredMark');
                                    if (!mark) {
                                        return;
                                    }
                                    const sync = function () {
                                        const selected = document.querySelector('input[name="realization_type"]:checked');
                                        mark.hidden = !selected || selected.value !== 'nista_od_navedenog';
                                    };
                                    document.querySelectorAll('input[name="realization_type"]').forEach(function (input) {
                                        input.addEventListener('change', sync);
                                    });
                                    sync();
                                })();
                            </script>
                        @endif
                        @error('realization_type')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            8. Navedite glavne kupce Vaših proizvoda/usluga tj. ciljnu grupu. (Proširite tabelu koliko je potrebno.)
                        </label>
                        <table class="dynamic-table" id="targetCustomersTable">
                            <thead>
                                <tr>
                                    <th>Ciljna grupa</th>
                                    <th>Opis</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody id="targetCustomersTableBody">
                                @php
                                    $targetCustomers = old('target_customers', $businessPlan->target_customers ?? [['group' => '', 'description' => '']]);
                                @endphp
                                @foreach($targetCustomers as $index => $item)
                                    <tr>
                                        <td><input type="text" name="target_customers[{{ $index }}][group]" class="form-control" value="{{ $item['group'] ?? '' }}"></td>
                                        <td><textarea name="target_customers[{{ $index }}][description]" class="form-control" rows="2">{{ $item['description'] ?? '' }}</textarea></td>
                                        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn-secondary" onclick="addTableRow('targetCustomersTableBody', ['group', 'description'])">+ Dodaj red</button>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            LOKACIJA
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                9. Gdje ćete prodavati Vaše proizvode/usluge? (fizička lokacija, online,…, proširite tabelu koliko je potrebno.)
                            </label>
                            <table class="dynamic-table" id="salesLocationsTable">
                                <thead>
                                    <tr>
                                        <th>Lokacija prodaje</th>
                                        <th>Opis</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="salesLocationsTableBody">
                                    @php
                                        $salesLocations = old('sales_locations', $businessPlan->sales_locations ?? [['location' => '', 'description' => '']]);
                                    @endphp
                                    @foreach($salesLocations as $index => $item)
                                        <tr>
                                            <td><input type="text" name="sales_locations[{{ $index }}][location]" class="form-control" value="{{ $item['location'] ?? '' }}"></td>
                                            <td><textarea name="sales_locations[{{ $index }}][description]" class="form-control" rows="2">{{ $item['description'] ?? '' }}</textarea></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('salesLocationsTableBody', ['location', 'description'])">+ Dodaj red</button>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                10. Ukoliko Vam je za realizaciju biznis ideje potreban poslovni prostor, da li imate lokaciju sa svom potrebnom infrastrukturom: struja, voda, put i dr. (označiti odgovarajući red sa x)?
                            </label>
                            <div class="radio-group">
                                <div class="radio-option">
                                    <input type="radio" name="has_business_space" value="sopstveni" id="space_own" {{ old('has_business_space', $businessPlan->has_business_space ?? '') === 'sopstveni' ? 'checked' : '' }}>
                                    <label for="space_own">Da, sopstveni prostor</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="has_business_space" value="iznajmljeni" id="space_rented" {{ old('has_business_space', $businessPlan->has_business_space ?? '') === 'iznajmljeni' ? 'checked' : '' }}>
                                    <label for="space_rented">Da, iznajmljeni prostor</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="has_business_space" value="trazim" id="space_searching" {{ old('has_business_space', $businessPlan->has_business_space ?? '') === 'trazim' ? 'checked' : '' }}>
                                    <label for="space_searching">Radim na pronalaženju lokacije</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="has_business_space" value="nemam" id="space_none" {{ old('has_business_space', $businessPlan->has_business_space ?? '') === 'nemam' ? 'checked' : '' }}>
                                    <label for="space_none">Nemam</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            CIJENA
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                11. Koje su trenutne/planirane cijene Vaših proizvoda/usluga? (Proširite tabelu koliko je potrebno)
                            </label>
                            <table class="dynamic-table" id="pricingTable">
                                <thead>
                                    <tr>
                                        <th>Proizvod/usluga</th>
                                        <th>Cijena (u EUR)</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="pricingTableBody">
                                    @php
                                        // Osiguraj da se učitaju svi podaci iz baze
                                        $pricing = old('pricing_table');
                                        if ($pricing === null && isset($businessPlan) && $businessPlan->pricing_table) {
                                            $pricing = $businessPlan->pricing_table;
                                        }
                                        if (empty($pricing)) {
                                            $pricing = [['product' => '', 'price' => '']];
                                        }
                                        // Osiguraj da je array
                                        if (!is_array($pricing)) {
                                            $pricing = [['product' => '', 'price' => '']];
                                        }
                                    @endphp
                                    @foreach($pricing as $index => $item)
                                        <tr>
                                            <td>
                                                @if($isPmBusinessPlan)
                                                    <textarea name="pricing_table[{{ $index }}][product]" class="form-control" rows="2">{{ $item['product'] ?? '' }}</textarea>
                                                @else
                                                    <input type="text" name="pricing_table[{{ $index }}][product]" class="form-control" value="{{ $item['product'] ?? '' }}">
                                                @endif
                                            </td>
                                            <td><input type="text" name="pricing_table[{{ $index }}][price]" class="form-control" value="{{ $item['price'] ?? '' }}"></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('pricingTableBody', ['product', 'price'])">+ Dodaj red</button>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                12. Koliki obim godišnje prodaje očekujete (u EUR)?
                            </label>
                            <input type="number" name="annual_sales_volume" class="form-control" value="{{ old('annual_sales_volume', $businessPlan->annual_sales_volume ?? '') }}" step="0.01" min="0" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                13. Učešće proizvoda/usluga u ukupnim prihodima (u %):
                            </label>
                            <table class="dynamic-table" id="revenueShareTable">
                                <thead>
                                    <tr>
                                        <th>Proizvod/usluga</th>
                                        <th>Učešće u ukupnim prihodima (%)</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="revenueShareTableBody">
                                    @php
                                        // Osiguraj da se učitaju svi podaci iz baze
                                        $revenueShare = old('revenue_share_table');
                                        if ($revenueShare === null && isset($businessPlan) && $businessPlan->revenue_share_table) {
                                            $revenueShare = $businessPlan->revenue_share_table;
                                        }
                                        if (empty($revenueShare)) {
                                            $revenueShare = [['product' => '', 'share' => '']];
                                        }
                                        // Osiguraj da je array
                                        if (!is_array($revenueShare)) {
                                            $revenueShare = [['product' => '', 'share' => '']];
                                        }
                                    @endphp
                                    @foreach($revenueShare as $index => $item)
                                        <tr>
                                            <td>
                                                @if($isPmBusinessPlan)
                                                    <textarea name="revenue_share_table[{{ $index }}][product]" class="form-control" rows="2">{{ $item['product'] ?? '' }}</textarea>
                                                @else
                                                    <input type="text" name="revenue_share_table[{{ $index }}][product]" class="form-control" value="{{ $item['product'] ?? '' }}">
                                                @endif
                                            </td>
                                            <td><input type="number" name="revenue_share_table[{{ $index }}][share]" class="form-control" value="{{ $item['share'] ?? '' }}" step="0.01" min="0" max="100"></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('revenueShareTableBody', ['product', 'share'])">+ Dodaj red</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            PROMOCIJA
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                14. Definišite Vašu marketing strategiju (prodor na tržište, distribucija proizvoda/usluga, komunikacija sa tržištem, promocija/reklama…proširite tabelu koliko je potrebno):
                            </label>
                            <textarea 
                                name="promotion" 
                                class="form-control @error('promotion') error @enderror"
                                rows="6"
                            >{{ old('promotion', $businessPlan->promotion ?? '') }}</textarea>
                            @error('promotion')
                                <div class="error-message">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            LJUDI
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                15. Zaposlenost i kvalifikaciona struktura
                            </label>
                            <table class="dynamic-table" id="employmentStructureTable">
                                <thead>
                                    <tr>
                                        <th>Godina</th>
                                        <th>Broj stalno zaposlenih</th>
                                        <th>Kvalifikaciona struktura zaposlenih</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="employmentStructureTableBody">
                                    @php
                                        $employmentStructure = old('employment_structure', $businessPlan->employment_structure ?? [['year' => '', 'employees' => '', 'qualifications' => '']]);
                                    @endphp
                                    @foreach($employmentStructure as $index => $item)
                                        <tr>
                                            <td><input type="text" name="employment_structure[{{ $index }}][year]" class="form-control" value="{{ $item['year'] ?? '' }}"></td>
                                            <td><input type="number" name="employment_structure[{{ $index }}][employees]" class="form-control" value="{{ $item['employees'] ?? '' }}" min="0"></td>
                                            <td><textarea name="employment_structure[{{ $index }}][qualifications]" class="form-control" rows="2">{{ $item['qualifications'] ?? '' }}</textarea></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('employmentStructureTableBody', ['year', 'employees', 'qualifications'])">+ Dodaj red</button>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                16. Da li ćete angažovati sezonske radnike (označiti odgovarajuću kolonu sa x)?
                            </label>
                            @php
                                $seasonalRaw = old('has_seasonal_workers', $businessPlan?->has_seasonal_workers);
                                $seasonalYes = $seasonalRaw === true || $seasonalRaw === 1 || $seasonalRaw === '1';
                                $seasonalNo = $seasonalRaw === false || $seasonalRaw === 0 || $seasonalRaw === '0';
                            @endphp
                            <div class="radio-group">
                                <div class="radio-option">
                                    <input type="radio" name="has_seasonal_workers" value="1" id="seasonal_yes" {{ $seasonalYes ? 'checked' : '' }}>
                                    <label for="seasonal_yes">Da</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="has_seasonal_workers" value="0" id="seasonal_no" {{ $seasonalNo ? 'checked' : '' }}>
                                    <label for="seasonal_no">Ne</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                17. Analiza konkurencije
                            </label>
                            @php
                                $competitionAnalysisValue = old('competition_analysis', $businessPlan->competition_analysis ?? '');
                                $competitionPart1 = old('competition_analysis_part1');
                                $competitionPart2 = old('competition_analysis_part2');
                                if ($competitionPart1 === null && $competitionPart2 === null && is_string($competitionAnalysisValue) && $competitionAnalysisValue !== '') {
                                    $parts = preg_split("/\n\n---\n\n/", $competitionAnalysisValue, 2);
                                    $competitionPart1 = $parts[0] ?? '';
                                    $competitionPart2 = $parts[1] ?? '';
                                }
                                $competitionPart1 = $competitionPart1 ?? '';
                                $competitionPart2 = $competitionPart2 ?? '';
                            @endphp
                            <div class="form-group">
                                <label class="form-label">Da li isti ili slični proizvodi već postoje na lokalnom nivou? (Izbjegavajte odgovore kojima se negira postojanje konkurencije.)</label>
                                <textarea name="competition_analysis_part1" class="form-control" rows="6">{{ $competitionPart1 }}</textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Navedite jake i slabe strane konkurencije. (Proširite tabelu koliko je potrebno)</label>
                                <textarea name="competition_analysis_part2" class="form-control" rows="6">{{ $competitionPart2 }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- III. POSLOVANJE -->
            <div class="form-card">
                <div class="form-section">
                    <h2>
                        <span class="section-number">III</span>
                        POSLOVANJE
                    </h2>
                    
                    <div class="form-group" id="question18WhenRegistered">
                        <label class="form-label">
                            18. Analiza dosadašnjeg poslovanja (Ne popunjavate ukoliko još niste registrovali biznis.)
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                a. Kratak opis poslovanja (istorija, proizvodi/usluge, klijenti, obim i potencijal za razvoj):
                            </label>
                            <textarea name="business_analysis" class="form-control" rows="6">{{ old('business_analysis', $businessPlan->business_analysis ?? '') }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                b. Kratka istorija poslovanja:
                            </label>
                            <table class="dynamic-table" id="businessHistoryTable">
                                <thead>
                                    <tr>
                                        <th>Godina</th>
                                        <th>Broj zaposlenih</th>
                                        <th>Godišnji promet</th>
                                        <th>Važne prekretnice u razvoju biznisa</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="businessHistoryTableBody">
                                    @php
                                        $businessHistory = old('business_history', $businessPlan->business_history ?? [['year' => '', 'employees' => '', 'revenue' => '', 'milestones' => '']]);
                                    @endphp
                                    @foreach($businessHistory as $index => $item)
                                        <tr>
                                            <td><input type="text" name="business_history[{{ $index }}][year]" class="form-control" value="{{ $item['year'] ?? '' }}"></td>
                                            <td><input type="number" name="business_history[{{ $index }}][employees]" class="form-control" value="{{ $item['employees'] ?? '' }}" min="0"></td>
                                            <td><input type="number" name="business_history[{{ $index }}][revenue]" class="form-control" value="{{ $item['revenue'] ?? '' }}" step="0.01" min="0"></td>
                                            <td><textarea name="business_history[{{ $index }}][milestones]" class="form-control" rows="2">{{ $item['milestones'] ?? '' }}</textarea></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('businessHistoryTableBody', ['year', 'employees', 'revenue', 'milestones'])">+ Dodaj red</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            19. Navedite što Vam je sve potrebno kako biste proizveli proizvod/uslugu. (Proširite tabelu koliko je potrebno)
                        </label>
                        <textarea name="required_resources" class="form-control" rows="6">{{ old('required_resources', $businessPlan->required_resources ?? '') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            20. Nabavno tržište
                        </label>
                        <div class="form-group">
                            <label class="form-label">
                                a. Gdje ćete nabavljati sirovine, alat, mašine, opremu, programe tj. sve što Vam je potrebno kako biste kreirali proizvod /pružili uslugu? (Proširite tabelu koliko je potrebno.)
                            </label>
                            <table class="dynamic-table" id="suppliersTable">
                                <thead>
                                    <tr>
                                        <th>Potrebno mi je</th>
                                        <th>Dobavljač</th>
                                        <th class="col-actions"></th>
                                    </tr>
                                </thead>
                                <tbody id="suppliersTableBody">
                                    @php
                                        // Osiguraj da se učitaju svi podaci iz baze
                                        $suppliers = old('suppliers_table');
                                        if ($suppliers === null && isset($businessPlan) && $businessPlan->suppliers_table) {
                                            $suppliers = $businessPlan->suppliers_table;
                                        }
                                        if (empty($suppliers)) {
                                            $suppliers = [['item' => '', 'supplier' => '']];
                                        }
                                        // Osiguraj da je array
                                        if (!is_array($suppliers)) {
                                            $suppliers = [['item' => '', 'supplier' => '']];
                                        }
                                    @endphp
                                    @foreach($suppliers as $index => $item)
                                        <tr>
                                            <td><input type="text" name="suppliers_table[{{ $index }}][item]" class="form-control" value="{{ $item['item'] ?? '' }}"></td>
                                            <td><input type="text" name="suppliers_table[{{ $index }}][supplier]" class="form-control" value="{{ $item['supplier'] ?? '' }}"></td>
                                            <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn-secondary" onclick="addTableRow('suppliersTableBody', ['item', 'supplier'])">+ Dodaj red</button>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                b. Koliki je obim godišnjih nabavki (u EUR) za sve što ste naveli u prethodnoj tabeli?
                            </label>
                            <input type="number" name="annual_purchases_volume" class="form-control" value="{{ old('annual_purchases_volume', $businessPlan->annual_purchases_volume ?? '') }}" step="0.01" min="0" placeholder="0.00">
                        </div>
                    </div>
                </div>
            </div>

            <!-- IV. FINANSIJE -->
            <div class="form-card print-break-after">
                <div class="form-section">
                    <h2>
                        <span class="section-number">IV</span>
                        FINANSIJE
                    </h2>
                    
                    <div class="form-group">
                        <label class="form-label">
                            21. Potrebna sredstva — koliki iznos Vam je potreban za realizaciju biznis ideje?
                        </label>
                        <input type="number" name="required_amount" class="form-control" value="{{ old('required_amount', $businessPlan->required_amount ?? $defaultData['required_amount'] ?? '') }}" step="0.01" min="0" placeholder="0.00">
                    </div>

                    @php
                        $financesNoticeConfirmed = (bool) old(
                            'finances_notice_confirmed',
                            $businessPlan?->finances_notice_confirmed ?? false
                        );
                    @endphp
                    @if($isOmladinsko)
                    <div class="finances-notice-box" id="financesNoticeBox">
                        <h3>Napomena — član 19 Odluke o podršci preduzetništvu mladih</h3>
                        <p style="margin: 0 0 12px;">
                            Fizičko lice, preduzetnik ili privredno društvo može konkurisati za cjelokupan iznos ili dio sredstava potrebnih za realizaciju biznis plana.
                        </p>
                        <p style="margin: 0 0 12px;">
                            Maksimalan iznos dodijeljenih sredstava za jedan biznis plan ne može biti veći od:
                        </p>
                        <ol>
                            <li>
                                <strong>30%</strong> ukupnog iznosa definisanog u Javnom konkursu za tekuću godinu — za start-up (inovativni tehnološki biznis).
                            </li>
                            <li>
                                <strong>20%</strong> ukupnog iznosa definisanog u Javnom konkursu za tekuću godinu — za fizička lica, preduzetnike i društva kojima ranije nijesu dodjeljivana budžetska sredstva Opštine Kotor za podršku preduzetništvu mladih.
                            </li>
                            <li>
                                <strong>15%</strong> ukupnog iznosa definisanog u Javnom konkursu za tekuću godinu — za preduzetnike i društva kojima su ranije dodjeljivana budžetska sredstva Opštine Kotor za podršku preduzetništvu mladih.
                            </li>
                        </ol>
                    </div>
                    @else
                    <div class="finances-notice-box" id="financesNoticeBox">
                        <h3>Napomena:</h3>
                        <p style="margin: 0 0 12px;">
                            Maksimalan iznos dodijeljenih sredstava za jedan biznis plan ne može iznositi više od:
                        </p>
                        <ol>
                            <li>
                                <strong>20%</strong> od ukupnog iznosa definisanog u Javnim konkursima za tekuću godinu za:
                                <ul style="margin: 8px 0 0; padding-left: 20px; list-style-type: disc;">
                                    <li>inovativne djelatnosti (stvaranje novog proizvoda/usluge ili bitno unaprijeđenje postojećeg, primjena novih tehnologija i novih načina proizvodnje ili pružanja usluge, novi model poslovanja ili upravljanja...);</li>
                                    <li>zeleno preduzetništvo (korišćenje ekološki prihvatljivih materijala i tehnologija, smanjenje zagađenja, otpada i potrošnje energije, korišćenje obnovljivih izvora energije, podstiče kružnu ekonomiju i održivi razvoj...).</li>
                                </ul>
                            </li>
                            <li>
                                <strong>10%</strong> od ukupnog iznosa definisanog u Javnim konkursima za tekuću godinu za fizička lica/preduzetnice/društva kojima ranije nisu dodjeljivana budžetska sredstva Opštine Kotor za podršku ženskom preduzetništvu.
                            </li>
                            <li>
                                <strong>5%</strong> od ukupnog iznosa definisanog u Javnim konkursima za tekuću godinu za preduzetnice/društva kojima su ranije dodjeljivana budžetska sredstva Opštine Kotor za podršku ženskom preduzetništvu.
                            </li>
                        </ol>
                    </div>
                    @endif

                    <div class="finances-notice-confirm" id="financesNoticeConfirmWrap">
                        <label>
                            <input
                                type="checkbox"
                                name="finances_notice_confirmed"
                                id="finances_notice_confirmed"
                                value="1"
                                {{ $financesNoticeConfirmed ? 'checked' : '' }}
                                @if($readOnly ?? false) disabled @endif
                            >
                            <span>Potvrđujem da je napomena pročitana: <span class="required">*</span></span>
                        </label>
                        @error('finances_notice_confirmed')
                            <div class="form-error" style="margin-top: 8px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div id="financesAfterNotice" class="finances-after-notice {{ $financesNoticeConfirmed ? '' : 'locked' }}">
                    <div class="form-group">
                        <label class="form-label">
                            22. Koliki iznos podrške tražite od Opštine Kotor i navedite na što biste tačno utrošiti tražena sredstva? (Proširite tabelu koliko je potrebno.)
                        </label>
                        <div class="form-group">
                            <label class="form-label">Iznos podrške:</label>
                            <input type="number" name="requested_amount" class="form-control" value="{{ old('requested_amount', $businessPlan->requested_amount ?? $defaultData['requested_amount'] ?? '') }}" step="0.01" min="0" placeholder="0.00">
                        </div>
                        <table class="dynamic-table" id="fundingSourcesTable">
                            <thead>
                                <tr>
                                    <th>Vrsta nabavke</th>
                                    <th>Cijena po predračunu (u EUR)</th>
                                    <th>Ukupno</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody id="fundingSourcesTableBody">
                                @php
                                    // Osiguraj da se učitaju svi podaci iz baze
                                    $fundingSources = old('funding_sources_table');
                                    if ($fundingSources === null && isset($businessPlan) && $businessPlan->funding_sources_table) {
                                        $fundingSources = $businessPlan->funding_sources_table;
                                    }
                                    if (empty($fundingSources)) {
                                        $fundingSources = [['type' => '', 'price' => '']];
                                    }
                                    // Osiguraj da je array
                                    if (!is_array($fundingSources)) {
                                        $fundingSources = [['type' => '', 'price' => '']];
                                    }
                                @endphp
                                @foreach($fundingSources as $index => $item)
                                    <tr>
                                        <td><input type="text" name="funding_sources_table[{{ $index }}][type]" class="form-control" value="{{ $item['type'] ?? '' }}"></td>
                                        <td><input type="number" name="funding_sources_table[{{ $index }}][price]" class="form-control funding-price" value="{{ $item['price'] ?? '' }}" step="0.01" min="0" oninput="calculateFundingTotal()"></td>
                                        <td><input type="text" class="form-control funding-total" value="{{ $item['price'] ?? '' }}" readonly style="background: #f9fafb;"></td>
                                        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background: #f9fafb; font-weight: 600;">
                                    <td colspan="2" style="text-align: right;">UKUPNO:</td>
                                    <td><input type="text" id="fundingGrandTotal" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td class="col-actions"></td>
                                </tr>
                            </tfoot>
                        </table>
                        <button type="button" class="btn-secondary" onclick="addTableRow('fundingSourcesTableBody', ['type', 'price'])">+ Dodaj red</button>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            23. Ukoliko Vam iznos podrške ne bude dovoljan za realizaciju biznis ideje, kako planirate pokriti ostatak? (označiti odgovarajući red sa x)
                        </label>
                        <div class="radio-group">
                            <div class="radio-option">
                                <input type="radio" name="funding_alternative" value="vlastita" id="funding_own" {{ old('funding_alternative', $businessPlan->funding_alternative ?? '') === 'vlastita' ? 'checked' : '' }}>
                                <label for="funding_own">Vlastita sredstva</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="funding_alternative" value="pozajmljena" id="funding_borrowed" {{ old('funding_alternative', $businessPlan->funding_alternative ?? '') === 'pozajmljena' ? 'checked' : '' }}>
                                <label for="funding_borrowed">Pozajmljena sredstva (porodica/prijatelji)</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="funding_alternative" value="kredit" id="funding_credit" {{ old('funding_alternative', $businessPlan->funding_alternative ?? '') === 'kredit' ? 'checked' : '' }}>
                                <label for="funding_credit">Kredit</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="funding_alternative" value="ostali" id="funding_other" {{ old('funding_alternative', $businessPlan->funding_alternative ?? '') === 'ostali' ? 'checked' : '' }}>
                                <label for="funding_other">Ostali izvori (ulagači, državne subvencije, fondovi, donacije, sponzorstva i dr.)</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="funding_alternative" value="ne_znam" id="funding_dont_know" {{ old('funding_alternative', $businessPlan->funding_alternative ?? '') === 'ne_znam' ? 'checked' : '' }}>
                                <label for="funding_dont_know">Ne znam</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            24. Projekcija prihoda u naredne 3 godine (Proširite tabelu koliko je potrebno):
                        </label>
                        <table class="dynamic-table" id="revenueProjectionTable">
                            <thead>
                                <tr>
                                    <th>Proizvod/usluga</th>
                                    <th>I godina (tekuća)</th>
                                    <th>II godina</th>
                                    <th>III godina</th>
                                    <th>Ukupno</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody id="revenueProjectionTableBody">
                                @php
                                    // Osiguraj da se učitaju svi podaci iz baze
                                    $revenueProjection = old('revenue_projection');
                                    if ($revenueProjection === null && isset($businessPlan) && $businessPlan->revenue_projection) {
                                        $revenueProjection = $businessPlan->revenue_projection;
                                    }
                                    if (empty($revenueProjection)) {
                                        $revenueProjection = [['product' => '', 'year1' => '', 'year2' => '', 'year3' => '']];
                                    }
                                    // Osiguraj da je array
                                    if (!is_array($revenueProjection)) {
                                        $revenueProjection = [['product' => '', 'year1' => '', 'year2' => '', 'year3' => '']];
                                    }
                                @endphp
                                @foreach($revenueProjection as $index => $item)
                                    @php
                                        $rowTotal = (float)($item['year1'] ?? 0) + (float)($item['year2'] ?? 0) + (float)($item['year3'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td><input type="text" name="revenue_projection[{{ $index }}][product]" class="form-control" value="{{ $item['product'] ?? '' }}"></td>
                                        <td><input type="number" name="revenue_projection[{{ $index }}][year1]" class="form-control revenue-year" value="{{ $item['year1'] ?? '' }}" step="0.01" min="0" oninput="calculateRevenueRowTotal(this)"></td>
                                        <td><input type="number" name="revenue_projection[{{ $index }}][year2]" class="form-control revenue-year" value="{{ $item['year2'] ?? '' }}" step="0.01" min="0" oninput="calculateRevenueRowTotal(this)"></td>
                                        <td><input type="number" name="revenue_projection[{{ $index }}][year3]" class="form-control revenue-year" value="{{ $item['year3'] ?? '' }}" step="0.01" min="0" oninput="calculateRevenueRowTotal(this)"></td>
                                        <td><input type="text" class="form-control revenue-total" value="{{ number_format($rowTotal, 2, ',', '.') }}" readonly style="background: #f9fafb;"></td>
                                        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background: #f9fafb; font-weight: 600;">
                                    <td style="text-align: right;">UKUPNO:</td>
                                    <td><input type="text" id="revenueYear1Total" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td><input type="text" id="revenueYear2Total" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td><input type="text" id="revenueYear3Total" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td><input type="text" id="revenueGrandTotal" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td class="col-actions"></td>
                                </tr>
                            </tfoot>
                        </table>
                        <button type="button" class="btn-secondary" onclick="addTableRow('revenueProjectionTableBody', ['product', 'year1', 'year2', 'year3'])">+ Dodaj red</button>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            25. Projekcija rashoda u naredne 3 godine (Proširite tabelu koliko je potrebno):
                        </label>
                        <table class="dynamic-table" id="expenseProjectionTable">
                            <thead>
                                <tr>
                                    <th>Vrsta troška</th>
                                    <th>I godina (tekuća)</th>
                                    <th>II godina</th>
                                    <th>III godina</th>
                                    <th>Ukupno</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody id="expenseProjectionTableBody">
                                <!-- Investicioni troškovi kategorija -->
                                <tr class="category-header" style="background: #f3f4f6; font-weight: 600;">
                                    <td colspan="5">Investicioni troškovi (alati, oprema, mašine, software, licence, osiguranja, amortizacija i sl.)</td>
                                    <td class="col-actions"></td>
                                </tr>
                                @php
                                    $investmentExpenses = old('investment_expenses', $businessPlan->investment_expenses ?? [['type' => '', 'year1' => '', 'year2' => '', 'year3' => '']]);
                                @endphp
                                @if(empty($investmentExpenses) || (count($investmentExpenses) === 1 && empty($investmentExpenses[0]['type'])))
                                    @php $investmentExpenses = [['type' => '', 'year1' => '', 'year2' => '', 'year3' => '']]; @endphp
                                @endif
                                @foreach($investmentExpenses as $index => $item)
                                    @php
                                        $rowTotal = (float)($item['year1'] ?? 0) + (float)($item['year2'] ?? 0) + (float)($item['year3'] ?? 0);
                                    @endphp
                                    <tr data-category="investment">
                                        <td><input type="text" name="investment_expenses[{{ $index }}][type]" class="form-control" value="{{ $item['type'] ?? '' }}" placeholder="Npr. Alati, oprema..."></td>
                                        <td><input type="number" name="investment_expenses[{{ $index }}][year1]" class="form-control expense-year" value="{{ $item['year1'] ?? '' }}" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
                                        <td><input type="number" name="investment_expenses[{{ $index }}][year2]" class="form-control expense-year" value="{{ $item['year2'] ?? '' }}" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
                                        <td><input type="number" name="investment_expenses[{{ $index }}][year3]" class="form-control expense-year" value="{{ $item['year3'] ?? '' }}" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
                                        <td><input type="text" class="form-control expense-total" value="{{ number_format($rowTotal, 2, ',', '.') }}" readonly style="background: #f9fafb;"></td>
                                        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                    </tr>
                                @endforeach
                                
                                <!-- Tekući troškovi kategorija -->
                                <tr class="category-header" style="background: #f3f4f6; font-weight: 600;">
                                    <td colspan="5">Tekući troškovi (sirovine, bruto zarade, renta, struja, voda, telefon, internet, marketing itd.)</td>
                                    <td class="col-actions"></td>
                                </tr>
                                @php
                                    $operatingExpenses = old('operating_expenses', $businessPlan->operating_expenses ?? [['type' => '', 'year1' => '', 'year2' => '', 'year3' => '']]);
                                @endphp
                                @if(empty($operatingExpenses) || (count($operatingExpenses) === 1 && empty($operatingExpenses[0]['type'])))
                                    @php $operatingExpenses = [['type' => '', 'year1' => '', 'year2' => '', 'year3' => '']]; @endphp
                                @endif
                                @foreach($operatingExpenses as $index => $item)
                                    @php
                                        $rowTotal = (float)($item['year1'] ?? 0) + (float)($item['year2'] ?? 0) + (float)($item['year3'] ?? 0);
                                    @endphp
                                    <tr data-category="operating">
                                        <td><input type="text" name="operating_expenses[{{ $index }}][type]" class="form-control" value="{{ $item['type'] ?? '' }}" placeholder="Npr. Sirovine, renta..."></td>
                                        <td><input type="number" name="operating_expenses[{{ $index }}][year1]" class="form-control expense-year" value="{{ $item['year1'] ?? '' }}" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
                                        <td><input type="number" name="operating_expenses[{{ $index }}][year2]" class="form-control expense-year" value="{{ $item['year2'] ?? '' }}" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
                                        <td><input type="number" name="operating_expenses[{{ $index }}][year3]" class="form-control expense-year" value="{{ $item['year3'] ?? '' }}" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
                                        <td><input type="text" class="form-control expense-total" value="{{ number_format($rowTotal, 2, ',', '.') }}" readonly style="background: #f9fafb;"></td>
                                        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background: #f9fafb; font-weight: 600;">
                                    <td style="text-align: right;">UKUPNO:</td>
                                    <td><input type="text" id="expenseYear1Total" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td><input type="text" id="expenseYear2Total" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td><input type="text" id="expenseYear3Total" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td><input type="text" id="expenseGrandTotal" class="form-control" value="0.00" readonly style="background: #fff; font-weight: 600;"></td>
                                    <td class="col-actions"></td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="no-print" style="margin-top: 12px;">
                            <button type="button" class="btn-secondary" onclick="addExpenseRow('investment')">+ Dodaj red (Investicioni troškovi)</button>
                            <button type="button" class="btn-secondary" onclick="addExpenseRow('operating')">+ Dodaj red (Tekući troškovi)</button>
                        </div>
                    </div>
                    </div>
                </div>
            </div>

            <!-- V. LJUDI & VI. RIZICI (same print page) -->
            <div class="print-chapter-group">
            <!-- V. LJUDI -->
            <div class="form-card">
                <div class="form-section">
                    <h2>
                        <span class="section-number">V</span>
                        LJUDI
                    </h2>
                    
                    <div class="form-group">
                        <label class="form-label">
                            26. Predstavite Vaše radno iskustvo, te opišite znanja i vještine koje posjedujete, a za koje smatrate da su od važnosti za realizaciju biznis plana. (Proširite tabelu koliko je potrebno.)
                        </label>
                        <textarea name="work_experience" class="form-control" rows="6">{{ old('work_experience', $businessPlan->work_experience ?? '') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            27. Za koje Vaše osobine smatrate da su prednosti, a koje osobine smatrate da biste trebali unaprijediti? (Proširite tabelu koliko je potrebno.)
                        </label>
                        <textarea name="personal_strengths_weaknesses" class="form-control" rows="6">{{ old('personal_strengths_weaknesses', $businessPlan->personal_strengths_weaknesses ?? '') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            28. Ko Vam je najveća podrška na Vašem preduzetničkom putovanju?
                        </label>
                        <input type="text" name="biggest_support" class="form-control" value="{{ old('biggest_support', $businessPlan->biggest_support ?? '') }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            29. Kako ćete rasporediti poslove?
                        </label>
                        <table class="dynamic-table" id="jobScheduleTable">
                            <thead>
                                <tr>
                                    <th>Dio biznis plana</th>
                                    <th>Ko bi mogao ovo raditi u početku?</th>
                                    <th>Ko bi ovo mogao raditi kasnije?</th>
                                </tr>
                            </thead>
                            <tbody id="jobScheduleTableBody">
                                @php
                                    $defaultJobSchedule = [
                                        ['part' => 'Marketing', 'initially' => '', 'later' => ''],
                                        ['part' => 'Poslovanje', 'initially' => '', 'later' => ''],
                                        ['part' => 'Finansije', 'initially' => '', 'later' => '']
                                    ];
                                    $jobSchedule = old('job_schedule', $businessPlan->job_schedule ?? $defaultJobSchedule);
                                    
                                    // Osiguraj da imamo sve tri kategorije
                                    $parts = array_column($jobSchedule, 'part');
                                    if (!in_array('Marketing', $parts)) {
                                        $jobSchedule[] = ['part' => 'Marketing', 'initially' => '', 'later' => ''];
                                    }
                                    if (!in_array('Poslovanje', $parts)) {
                                        $jobSchedule[] = ['part' => 'Poslovanje', 'initially' => '', 'later' => ''];
                                    }
                                    if (!in_array('Finansije', $parts)) {
                                        $jobSchedule[] = ['part' => 'Finansije', 'initially' => '', 'later' => ''];
                                    }
                                    
                                    // Sortiraj da budu u redosledu: Marketing, Poslovanje, Finansije
                                    usort($jobSchedule, function($a, $b) {
                                        $order = ['Marketing' => 1, 'Poslovanje' => 2, 'Finansije' => 3];
                                        $aOrder = $order[$a['part']] ?? 999;
                                        $bOrder = $order[$b['part']] ?? 999;
                                        return $aOrder <=> $bOrder;
                                    });
                                @endphp
                                @foreach($jobSchedule as $index => $item)
                                    @php
                                        $isFixed = in_array($item['part'], ['Marketing', 'Poslovanje', 'Finansije']);
                                    @endphp
                                    <tr data-part="{{ $item['part'] }}" data-fixed="{{ $isFixed ? 'true' : 'false' }}">
                                        <td>
                                            @if($isFixed)
                                                <input type="text" name="job_schedule[{{ $index }}][part]" class="form-control" value="{{ $item['part'] }}" readonly style="background: #f9fafb; font-weight: 600;">
                                            @else
                                                <input type="text" name="job_schedule[{{ $index }}][part]" class="form-control" value="{{ $item['part'] ?? '' }}">
                                            @endif
                                        </td>
                                        <td><textarea name="job_schedule[{{ $index }}][initially]" class="form-control" rows="2" placeholder="-">{{ $item['initially'] ?? '' }}</textarea></td>
                                        <td><textarea name="job_schedule[{{ $index }}][later]" class="form-control" rows="2" placeholder="-">{{ $item['later'] ?? '' }}</textarea></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn-secondary" onclick="addJobScheduleRow()">+ Dodaj red</button>
                    </div>
                </div>
            </div>

            <!-- VI. RIZICI -->
            <div class="form-card">
                <div class="form-section">
                    <h2>
                        <span class="section-number">VI</span>
                        RIZICI
                    </h2>
                    
                    <div class="form-group">
                        <label class="form-label">
                            30. Matrica upravljanja rizicima (Proširite tabelu koliko je potrebno):
                        </label>
                        <table class="dynamic-table" id="riskMatrixTable">
                            <thead>
                                <tr>
                                    <th>Rizik</th>
                                    <th>Vjerovatnoća da će se dogoditi</th>
                                    <th>Uticaj na Vaše poslovanje</th>
                                    <th>Mjere koje ćete preduzeti</th>
                                    <th>Odgovorna osoba (Ko će to uraditi?)</th>
                                    <th class="col-actions"></th>
                                </tr>
                            </thead>
                            <tbody id="riskMatrixTableBody">
                                @php
                                    $riskMatrix = old('risk_matrix', $businessPlan->risk_matrix ?? [['risk' => '', 'probability' => '', 'impact' => '', 'measures' => '', 'responsible' => '']]);
                                @endphp
                                @foreach($riskMatrix as $index => $item)
                                    <tr>
                                        <td><input type="text" name="risk_matrix[{{ $index }}][risk]" class="form-control" value="{{ $item['risk'] ?? '' }}"></td>
                                        <td><textarea name="risk_matrix[{{ $index }}][probability]" class="form-control" rows="2">{{ $item['probability'] ?? '' }}</textarea></td>
                                        <td><textarea name="risk_matrix[{{ $index }}][impact]" class="form-control" rows="2">{{ $item['impact'] ?? '' }}</textarea></td>
                                        <td><textarea name="risk_matrix[{{ $index }}][measures]" class="form-control" rows="2">{{ $item['measures'] ?? '' }}</textarea></td>
                                        <td><input type="text" name="risk_matrix[{{ $index }}][responsible]" class="form-control" value="{{ $item['responsible'] ?? '' }}"></td>
                                        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn-secondary" onclick="addTableRow('riskMatrixTableBody', ['risk', 'probability', 'impact', 'measures', 'responsible'])">+ Dodaj red</button>
                    </div>
                </div>
            </div>
            </div>

            <!-- Dugme za slanje -->
            @if(!$readOnly)
                <div class="form-card no-print" style="text-align: center;">
                    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                        <button type="button" id="bpSubmitBtn" class="btn-primary" style="padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;">
                            <span id="bpSubmitBtnText">{{ ($businessPlan && \App\Support\BusinessPlanM2Completeness::isFullyFilled($businessPlan, $application)) ? 'Sačuvaj biznis plan' : 'Sačuvaj nacrt biznis plana' }}</span>
                        </button>
                    </div>
                </div>
            @endif
        </form>

        <p class="no-print bp-back-to-application">
            <a href="{{ $applicationReviewUrl }}">← Nazad na pregled prijave</a>
        </p>

        @php
            // Dok se obrazac popunjava, štampa ostaje korisniku koji ga smije mijenjati.
            // Na zaključanom obrascu vlasnik štampa samo PM i ŽP. Predsjednik Komisije zadržava svoje pravo.
            $canPrintBusinessPlan = false;
            $printViewer = auth()->user();
            $ownsBusinessPlan = $printViewer && (int) $application->user_id === (int) $printViewer->id;
            $profileKey = \App\Services\Competitions\Profile\CompetitionProfileResolver::resolve(
                $application->competition?->type
            )->key();
            $lockedPmOrZpOwner = ($readOnly ?? false)
                && $ownsBusinessPlan
                && in_array($profileKey, [
                    \App\Services\Competitions\Profile\CompetitionProfileResolver::TYPE_YOUTH,
                    \App\Services\Competitions\Profile\CompetitionProfileResolver::TYPE_WOMEN,
                ], true);
            if (! ($readOnly ?? false) || $lockedPmOrZpOwner) {
                $canPrintBusinessPlan = true;
            } elseif ($printViewer && $application->competition) {
                $competitionId = $application->competition->commission_id;
                $commissionMember = $competitionId
                    ? \App\Models\CommissionMember::activeForCommission($printViewer->id, $competitionId)
                    : null;
                if ($commissionMember && $commissionMember->position === 'predsjednik') {
                    $canPrintBusinessPlan = true;
                }
            }
        @endphp

        @if($canPrintBusinessPlan)
            <div class="form-card no-print" style="text-align: center; margin-top: 8px; margin-bottom: 24px;">
                <button type="button" class="btn-primary" onclick="if (window.obrazacPrintMultiline) { window.obrazacPrintMultiline.sync(); } window.print();" style="padding: 10px 24px; font-size: 14px; min-width: 180px;">
                    Štampaj
                </button>
            </div>
        @endif

        @if($isPmBusinessPlan)
            <script src="{{ asset('js/obrazac-print-multiline.js') }}?v={{ @filemtime(public_path('js/obrazac-print-multiline.js')) ?: time() }}"></script>
        @endif
    </div>
</div>

<script>
function toggleRegisteredBusinessFields() {
    const locked = document.querySelector('input[name="has_registered_business"][type="hidden"]');
    const hasBusiness = locked
        ? locked.value === '1'
        : document.querySelector('input[name="has_registered_business"]:checked')?.value === '1';
    const fields = document.getElementById('registeredBusinessFields');
    const napomena = document.getElementById('napomenaNemaRegistraciju');
    if (hasBusiness) {
        fields.classList.add('show');
        if (napomena) napomena.classList.remove('show');
    } else {
        fields.classList.remove('show');
        if (napomena) napomena.classList.add('show');
    }
}

function addTableRow(tableBodyId, fieldNames) {
    const tbody = document.getElementById(tableBodyId);
    const row = document.createElement('tr');
    const rowIndex = tbody.children.length;
    
    // Ispravljeno: Generiši pravilno ime tabele
    let tableName = tableBodyId.replace('TableBody', '');
    // Konvertuj camelCase u snake_case
    tableName = tableName.replace(/([A-Z])/g, '_$1').toLowerCase();
    // Ukloni vodeći underscore ako postoji
    if (tableName.startsWith('_')) {
        tableName = tableName.substring(1);
    }
    // Dodaj _table na kraj (osim za tabele koje već imaju drugačiji format)
    // Mapa za konverziju imena tabela
    const tableNameMap = {
        'products_services': 'products_services_table',
        'pricing': 'pricing_table',
        'revenue_share': 'revenue_share_table',
        'suppliers': 'suppliers_table',
        'target_customers': 'target_customers',
        'sales_locations': 'sales_locations',
        'employment_structure': 'employment_structure',
        'business_history': 'business_history',
        'job_schedule': 'job_schedule',
        'funding_sources': 'funding_sources_table',
        'revenue_projection': 'revenue_projection',
        'expense_projection': 'expense_projection'
    };
    // Ako postoji u mapi, koristi mapirano ime, inače dodaj _table
    if (tableNameMap[tableName]) {
        tableName = tableNameMap[tableName];
    } else if (!tableName.endsWith('_table') && !tableName.includes('_')) {
        tableName = tableName + '_table';
    }
    
    fieldNames.forEach(fieldName => {
        const cell = document.createElement('td');
        if (fieldName === 'description' || fieldName === 'qualifications' || fieldName === 'initially' || fieldName === 'later' || fieldName === 'probability' || fieldName === 'impact' || fieldName === 'measures' || fieldName === 'milestones') {
            const textarea = document.createElement('textarea');
            textarea.name = `${tableName}[${rowIndex}][${fieldName}]`;
            textarea.className = 'form-control';
            textarea.rows = 2;
            cell.appendChild(textarea);
        } else if (fieldName === 'share' || fieldName === 'employees' || fieldName === 'price' || fieldName === 'revenue' || fieldName === 'year1' || fieldName === 'year2' || fieldName === 'year3') {
            const input = document.createElement('input');
            input.type = 'number';
            input.name = `${tableName}[${rowIndex}][${fieldName}]`;
            input.className = 'form-control';
            input.step = '0.01';
            input.min = '0';
            if (fieldName === 'share') {
                input.max = '100';
            }
            // Dodaj event listener za automatsko računanje
            if (fieldName === 'price' && tableBodyId === 'fundingSourcesTableBody') {
                input.className += ' funding-price';
                input.oninput = function() { calculateFundingTotal(); };
            } else if (fieldName === 'year1' || fieldName === 'year2' || fieldName === 'year3') {
                if (tableBodyId === 'revenueProjectionTableBody') {
                    input.className += ' revenue-year';
                    input.oninput = function() { calculateRevenueRowTotal(this); };
                } else if (tableBodyId === 'expenseProjectionTableBody') {
                    input.className += ' expense-year';
                    input.oninput = function() { calculateExpenseRowTotal(this); };
                }
            }
            cell.appendChild(input);
        } else if (fieldName === 'product' && document.querySelector('.pm-business-plan-print') && (tableBodyId === 'pricingTableBody' || tableBodyId === 'revenueShareTableBody')) {
            const textarea = document.createElement('textarea');
            textarea.name = `${tableName}[${rowIndex}][${fieldName}]`;
            textarea.className = 'form-control';
            textarea.rows = 2;
            cell.appendChild(textarea);
        } else {
            const input = document.createElement('input');
            input.type = 'text';
            input.name = `${tableName}[${rowIndex}][${fieldName}]`;
            input.className = 'form-control';
            cell.appendChild(input);
        }
        row.appendChild(cell);
    });
    
    // Dodaj kolonu "Ukupno" ako je potrebno
    if (tableBodyId === 'fundingSourcesTableBody') {
        const totalCell = document.createElement('td');
        const totalInput = document.createElement('input');
        totalInput.type = 'text';
        totalInput.className = 'form-control funding-total';
        totalInput.readOnly = true;
        totalInput.style.background = '#f9fafb';
        totalInput.value = '0.00';
        totalCell.appendChild(totalInput);
        row.appendChild(totalCell);
    } else if (tableBodyId === 'revenueProjectionTableBody') {
        const totalCell = document.createElement('td');
        const totalInput = document.createElement('input');
        totalInput.type = 'text';
        totalInput.className = 'form-control revenue-total';
        totalInput.readOnly = true;
        totalInput.style.background = '#f9fafb';
        totalInput.value = '0.00';
        totalCell.appendChild(totalInput);
        row.appendChild(totalCell);
    } else if (tableBodyId === 'expenseProjectionTableBody') {
        const totalCell = document.createElement('td');
        const totalInput = document.createElement('input');
        totalInput.type = 'text';
        totalInput.className = 'form-control expense-total';
        totalInput.readOnly = true;
        totalInput.style.background = '#f9fafb';
        totalInput.value = '0.00';
        totalCell.appendChild(totalInput);
        row.appendChild(totalCell);
    }
    
    const actionCell = document.createElement('td');
    actionCell.className = 'col-actions';
    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn-secondary';
    removeBtn.textContent = 'Ukloni';
    removeBtn.onclick = function() { removeTableRow(this); };
    actionCell.appendChild(removeBtn);
    row.appendChild(actionCell);
    
    tbody.appendChild(row);
    if (window.obrazacPrintMultiline) {
        window.obrazacPrintMultiline.sync();
    }
}

function removeTableRow(button) {
    const row = button.closest('tr');
    const isFixed = row.getAttribute('data-fixed') === 'true';
    
    if (isFixed) {
        alert('Ne možete obrisati ovaj red. Ovo je obavezna kategorija.');
        return;
    }
    
    // Ne briši category-header redove
    if (row.classList.contains('category-header')) {
        return;
    }
    
    const tbody = row.parentElement;
    const category = row.getAttribute('data-category');
    row.remove();
    
    // Ažuriraj indekse svih preostalih redova nakon brisanja
    // Za expense_projection tabele, ažuriraj samo redove u istoj kategoriji
    if (category) {
        // Ažuriraj indekse samo za redove u istoj kategoriji
        const categoryRows = tbody.querySelectorAll(`tr[data-category="${category}"]`);
        categoryRows.forEach((remainingRow, index) => {
            const inputs = remainingRow.querySelectorAll('input[name], textarea[name]');
            inputs.forEach(input => {
                const name = input.name;
                // Pronađi ime tabele i polje iz name atributa
                const match = name.match(/^([^\[]+)\[\d+\]\[([^\]]+)\]$/);
                if (match) {
                    const tableName = match[1];
                    const fieldName = match[2];
                    // Ažuriraj indeks
                    input.name = `${tableName}[${index}][${fieldName}]`;
                }
            });
        });
    } else {
        // Za obične tabele, ažuriraj sve redove
        const rows = tbody.querySelectorAll('tr:not(.category-header)');
        rows.forEach((remainingRow, index) => {
            const inputs = remainingRow.querySelectorAll('input[name], textarea[name]');
            inputs.forEach(input => {
                const name = input.name;
                // Pronađi ime tabele i polje iz name atributa
                const match = name.match(/^([^\[]+)\[\d+\]\[([^\]]+)\]$/);
                if (match) {
                    const tableName = match[1];
                    const fieldName = match[2];
                    // Ažuriraj indeks
                    input.name = `${tableName}[${index}][${fieldName}]`;
                }
            });
        });
    }
    
    // Ponovo izračunaj ukupno nakon brisanja reda
    calculateFundingTotal();
    calculateRevenueGrandTotal();
    calculateExpenseGrandTotal();
}

function addJobScheduleRow() {
    const tbody = document.getElementById('jobScheduleTableBody');
    const rows = tbody.querySelectorAll('tr');
    const rowIndex = rows.length;
    
    const newRow = document.createElement('tr');
    newRow.setAttribute('data-fixed', 'false');
    newRow.innerHTML = `
        <td><input type="text" name="job_schedule[${rowIndex}][part]" class="form-control" placeholder="Dio biznis plana"></td>
        <td><textarea name="job_schedule[${rowIndex}][initially]" class="form-control" rows="2" placeholder="-"></textarea></td>
        <td><textarea name="job_schedule[${rowIndex}][later]" class="form-control" rows="2" placeholder="-"></textarea></td>
    `;
    
    tbody.appendChild(newRow);
}

// Funkcije za računanje ukupnih iznosa
function calculateFundingTotal() {
    const rows = document.querySelectorAll('#fundingSourcesTableBody tr');
    let grandTotal = 0;
    
    rows.forEach(row => {
        const priceInput = row.querySelector('.funding-price');
        const totalInput = row.querySelector('.funding-total');
        const price = parseFloat(priceInput?.value || 0);
        totalInput.value = price.toFixed(2).replace('.', ',');
        grandTotal += price;
    });
    
    const grandTotalInput = document.getElementById('fundingGrandTotal');
    if (grandTotalInput) {
        grandTotalInput.value = grandTotal.toFixed(2).replace('.', ',');
    }
}

function calculateRevenueRowTotal(input) {
    // Pozovi funkciju koja računa sve ukupne iznose
    calculateRevenueGrandTotal();
}

function calculateRevenueGrandTotal() {
    const rows = document.querySelectorAll('#revenueProjectionTableBody tr');
    let year1Total = 0;
    let year2Total = 0;
    let year3Total = 0;
    let grandTotal = 0;
    
    rows.forEach(row => {
        const year1 = parseFloat(row.querySelector('input[name*="[year1]"]')?.value || 0);
        const year2 = parseFloat(row.querySelector('input[name*="[year2]"]')?.value || 0);
        const year3 = parseFloat(row.querySelector('input[name*="[year3]"]')?.value || 0);
        const totalInput = row.querySelector('.revenue-total');
        const total = year1 + year2 + year3;
        
        year1Total += year1;
        year2Total += year2;
        year3Total += year3;
        grandTotal += total;
        
        if (totalInput) {
            totalInput.value = total.toFixed(2).replace('.', ',');
        }
    });
    
    const year1TotalInput = document.getElementById('revenueYear1Total');
    const year2TotalInput = document.getElementById('revenueYear2Total');
    const year3TotalInput = document.getElementById('revenueYear3Total');
    const grandTotalInput = document.getElementById('revenueGrandTotal');
    
    if (year1TotalInput) {
        year1TotalInput.value = year1Total.toFixed(2).replace('.', ',');
    }
    if (year2TotalInput) {
        year2TotalInput.value = year2Total.toFixed(2).replace('.', ',');
    }
    if (year3TotalInput) {
        year3TotalInput.value = year3Total.toFixed(2).replace('.', ',');
    }
    if (grandTotalInput) {
        grandTotalInput.value = grandTotal.toFixed(2).replace('.', ',');
    }
}

function calculateExpenseRowTotal(input) {
    // Pozovi funkciju koja računa sve ukupne iznose
    calculateExpenseGrandTotal();
}

function calculateExpenseGrandTotal() {
    const tbody = document.getElementById('expenseProjectionTableBody');
    const rows = tbody.querySelectorAll('tr:not(.category-header)');
    
    let year1Total = 0;
    let year2Total = 0;
    let year3Total = 0;
    let grandTotal = 0;
    
    rows.forEach(row => {
        const year1 = parseFloat(row.querySelector('input[name*="[year1]"]')?.value || 0);
        const year2 = parseFloat(row.querySelector('input[name*="[year2]"]')?.value || 0);
        const year3 = parseFloat(row.querySelector('input[name*="[year3]"]')?.value || 0);
        const totalInput = row.querySelector('.expense-total');
        const total = year1 + year2 + year3;
        
        year1Total += year1;
        year2Total += year2;
        year3Total += year3;
        grandTotal += total;
        
        if (totalInput) {
            totalInput.value = total.toFixed(2).replace('.', ',');
        }
    });
    
    const year1TotalInput = document.getElementById('expenseYear1Total');
    const year2TotalInput = document.getElementById('expenseYear2Total');
    const year3TotalInput = document.getElementById('expenseYear3Total');
    const grandTotalInput = document.getElementById('expenseGrandTotal');
    
    if (year1TotalInput) {
        year1TotalInput.value = year1Total.toFixed(2).replace('.', ',');
    }
    if (year2TotalInput) {
        year2TotalInput.value = year2Total.toFixed(2).replace('.', ',');
    }
    if (year3TotalInput) {
        year3TotalInput.value = year3Total.toFixed(2).replace('.', ',');
    }
    if (grandTotalInput) {
        grandTotalInput.value = grandTotal.toFixed(2).replace('.', ',');
    }
}

function addExpenseRow(category) {
    const tbody = document.getElementById('expenseProjectionTableBody');
    const categoryRows = Array.from(tbody.querySelectorAll('tr.category-header'));
    
    let targetRow = null;
    if (category === 'investment') {
        targetRow = categoryRows.find(row => row.textContent.includes('Investicioni troškovi'));
    } else {
        targetRow = categoryRows.find(row => row.textContent.includes('Tekući troškovi'));
    }
    
    if (!targetRow) return;
    
    // Pronađi poslednji red u toj kategoriji
    let currentRow = targetRow.nextElementSibling;
    let lastRowInCategory = targetRow;
    
    while (currentRow && !currentRow.classList.contains('category-header')) {
        lastRowInCategory = currentRow;
        currentRow = currentRow.nextElementSibling;
    }
    
    // Broj redova u kategoriji
    const categoryRowsList = Array.from(tbody.querySelectorAll(`tr[data-category="${category}"]`));
    const rowIndex = categoryRowsList.length;
    
    const newRow = document.createElement('tr');
    newRow.setAttribute('data-category', category);
    
    const fieldName = category === 'investment' ? 'investment_expenses' : 'operating_expenses';
    
    newRow.innerHTML = `
        <td><input type="text" name="${fieldName}[${rowIndex}][type]" class="form-control" placeholder="Npr. ${category === 'investment' ? 'Alati, oprema...' : 'Sirovine, renta...'}"></td>
        <td><input type="number" name="${fieldName}[${rowIndex}][year1]" class="form-control expense-year" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
        <td><input type="number" name="${fieldName}[${rowIndex}][year2]" class="form-control expense-year" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
        <td><input type="number" name="${fieldName}[${rowIndex}][year3]" class="form-control expense-year" step="0.01" min="0" oninput="calculateExpenseRowTotal(this)"></td>
        <td><input type="text" class="form-control expense-total" value="0.00" readonly style="background: #f9fafb;"></td>
        <td class="col-actions"><button type="button" class="btn-secondary" onclick="removeTableRow(this)">Ukloni</button></td>
    `;
    
    lastRowInCategory.insertAdjacentElement('afterend', newRow);
    calculateExpenseGrandTotal();
}

// Pozovi funkcije za računanje pri učitavanju stranice
document.addEventListener('DOMContentLoaded', function() {
    // Read-only mod - onemogući sva polja ako je readOnly = true
    @if($readOnly ?? false)
        const form = document.getElementById('businessPlanForm');
        if (form) {
            // Onemogući sva polja u formi (readonly za input/textarea, disabled za select i button)
            const allFields = form.querySelectorAll('input, select, textarea');
            allFields.forEach(field => {
                if (field.type !== 'hidden' && field.type !== 'submit' && field.type !== 'button') {
                    if (field.tagName === 'SELECT' || field.type === 'checkbox' || field.type === 'radio') {
                        field.setAttribute('disabled', 'disabled');
                    } else {
                        field.setAttribute('readonly', 'readonly');
                    }
                    field.style.cursor = 'not-allowed';
                    field.style.backgroundColor = '#f9fafb';
                }
            });
            
            // Sakrij sva dugmad za dodavanje redova
            const addRowButtons = form.querySelectorAll('button[type="button"]');
            addRowButtons.forEach(button => {
                button.style.display = 'none';
            });
        }
    @endif
    
    calculateFundingTotal();
    calculateRevenueGrandTotal();
    calculateExpenseGrandTotal();

    const financesNoticeCheckbox = document.getElementById('finances_notice_confirmed');
    const financesAfterNotice = document.getElementById('financesAfterNotice');
    const financesNoticeConfirmWrap = document.getElementById('financesNoticeConfirmWrap');

    function updateFinancesNoticeLock() {
        if (!financesNoticeCheckbox || !financesAfterNotice) {
            return;
        }
        if (financesNoticeCheckbox.checked) {
            financesAfterNotice.classList.remove('locked');
            if (financesNoticeConfirmWrap) {
                financesNoticeConfirmWrap.classList.remove('has-error');
            }
        } else {
            financesAfterNotice.classList.add('locked');
        }
    }

    function isFinancesNoticeConfirmed() {
        return financesNoticeCheckbox && financesNoticeCheckbox.checked;
    }

    if (financesNoticeCheckbox) {
        financesNoticeCheckbox.addEventListener('change', updateFinancesNoticeLock);
        updateFinancesNoticeLock();
    }

    // Funkcionalnost za dinamičko dugme na formi biznis plana
    const bpForm = document.getElementById('businessPlanForm');
    const bpSubmitBtn = document.getElementById('bpSubmitBtn');
    const bpSubmitBtnText = document.getElementById('bpSubmitBtnText');
    const isOmladinsko = @json((bool) $isOmladinsko);
    const isZensko = @json((bool) ($isZensko ?? false));

    // Obavezna polja koja treba provjeriti
    const requiredFields = [
        'business_idea_name',
        'applicant_name',
        'applicant_jmbg',
        'applicant_address',
        'applicant_phone',
        'applicant_email'
    ];
    if (isZensko) {
        requiredFields.push('summary');
    }

    function isValidPib(value) {
        return /^[0-9]{8}$/.test((value || '').trim());
    }

    function validatePibField() {
        const locked = document.querySelector('input[name="has_registered_business"][type="hidden"]');
        const hasBusiness = locked
            ? locked.value === '1'
            : document.querySelector('input[name="has_registered_business"]:checked')?.value === '1';
        const pibField = bpForm ? bpForm.querySelector('input[name="pib"]') : null;
        if (!pibField || !hasBusiness) {
            return true;
        }

        const pibValue = pibField.value.trim();
        if (!pibValue) {
            return true;
        }

        return isValidPib(pibValue);
    }

    // Funkcija za provjeru da li su sva obavezna polja popunjena
    function checkRequiredFields() {
        let allFilled = true;
        
        requiredFields.forEach(fieldName => {
            const field = bpForm.querySelector(`[name="${fieldName}"]`);
            if (field) {
                const value = field.value ? field.value.trim() : '';
                if (!value) {
                    allFilled = false;
                }
            } else {
                allFilled = false;
            }
        });
        
        return allFilled;
    }

    function m2FieldShown(field) {
        if (!field || field.disabled || field.type === 'hidden') {
            return false;
        }
        const conditional = field.closest('.conditional-field');
        if (conditional && !conditional.classList.contains('show')) {
            return false;
        }
        const question18 = field.closest('#question18WhenRegistered');
        const registered = bpForm.querySelector('input[name="has_registered_business"]')?.value === '1';
        if (question18 && !registered) {
            return false;
        }
        if (field.name === 'vat_number') {
            return false;
        }
        if (field.name === 'realization_other_text') {
            return isOmladinsko && bpForm.querySelector('input[name="realization_type"]:checked')?.value === 'nista_od_navedenog';
        }
        return true;
    }

    function m2ValueFilled(field) {
        return !!field && field.value.trim() !== '';
    }

    function m2RowHasAnswer(row) {
        const fields = row.querySelectorAll('input[name], textarea[name]');
        for (const field of fields) {
            if (field.readOnly || field.disabled || field.type === 'hidden') {
                continue;
            }
            if (m2ValueFilled(field)) {
                return true;
            }
        }
        return false;
    }

    function m2TableAnswered(tbodyId) {
        const body = document.getElementById(tbodyId);
        if (!body || !m2FieldShown(body)) {
            return true;
        }
        for (const row of body.querySelectorAll('tr')) {
            if (!row.classList.contains('category-header') && m2RowHasAnswer(row)) {
                return true;
            }
        }
        return false;
    }

    function m2ExpenseAnswered(category) {
        const rows = bpForm.querySelectorAll('tr[data-category="' + category + '"]');
        for (const row of rows) {
            if (m2RowHasAnswer(row)) {
                return true;
            }
        }
        return false;
    }

    function m2JobScheduleAnswered() {
        const body = document.getElementById('jobScheduleTableBody');
        if (!body) {
            return false;
        }
        for (const row of body.querySelectorAll('tr')) {
            const initially = row.querySelector('[name$="[initially]"]');
            const later = row.querySelector('[name$="[later]"]');
            const part = row.querySelector('[name$="[part]"]');
            if (row.dataset.fixed === 'true') {
                if (!m2ValueFilled(initially) || !m2ValueFilled(later)) {
                    return false;
                }
                continue;
            }
            if (!m2RowHasAnswer(row)) {
                continue;
            }
            if (!m2ValueFilled(part) || !m2ValueFilled(initially) || !m2ValueFilled(later)) {
                return false;
            }
        }
        return true;
    }

    function m2RadioAnswered(name) {
        return !!bpForm.querySelector('input[type="radio"][name="' + name + '"]:checked');
    }

    function m2ScalarAnswered(name) {
        const field = bpForm.querySelector('[name="' + name + '"]');
        if (!field || !m2FieldShown(field)) {
            return true;
        }
        return m2ValueFilled(field);
    }

    function isDisplayedM2Complete() {
        if (!bpForm) {
            return false;
        }

        const scalars = [
            'business_idea_name', 'applicant_name', 'applicant_jmbg', 'applicant_address',
            'applicant_phone', 'applicant_email', 'promotion', 'required_resources',
            'work_experience', 'personal_strengths_weaknesses', 'biggest_support',
            'annual_sales_volume', 'annual_purchases_volume', 'required_amount', 'requested_amount',
            'competition_analysis_part1', 'competition_analysis_part2',
            'registration_form', 'company_name', 'pib', 'company_address', 'company_phone',
            'company_email', 'company_website', 'bank_account', 'business_analysis',
            'realization_other_text'
        ];
        if (scalars.some(name => !m2ScalarAnswered(name))) {
            return false;
        }

        if (!m2RadioAnswered('funding_alternative')) {
            return false;
        }

        const notice = bpForm.querySelector('#finances_notice_confirmed');
        if (!notice || !notice.checked) {
            return false;
        }

        const tables = [
            'productsServicesTableBody', 'targetCustomersTableBody', 'salesLocationsTableBody',
            'pricingTableBody', 'revenueShareTableBody', 'employmentStructureTableBody',
            'suppliersTableBody', 'fundingSourcesTableBody', 'revenueProjectionTableBody',
            'riskMatrixTableBody'
        ];
        const registered = bpForm.querySelector('input[name="has_registered_business"]')?.value === '1';
        if (registered) {
            tables.push('businessHistoryTableBody');
        }
        if (tables.some(id => !m2TableAnswered(id))) {
            return false;
        }

        return m2ExpenseAnswered('investment')
            && m2ExpenseAnswered('operating')
            && m2JobScheduleAnswered();
    }

    // Funkcija za ažuriranje teksta dugmeta i informacije
    function updateSubmitButton() {
        if (!bpForm || !bpSubmitBtn) return;

        const allFilled = isDisplayedM2Complete();
        bpSubmitBtnText.textContent = allFilled ? 'Sačuvaj biznis plan' : 'Sačuvaj nacrt biznis plana';
        bpSubmitBtn.className = allFilled ? 'btn-primary' : 'btn-secondary';
        bpSubmitBtn.style.padding = '12px 24px';
        bpSubmitBtn.style.fontSize = '14px';
    }

    // Funkcija za rukovanje klikom na dugme (samo ako nije readOnly)
    // Funkcija za re-indeksiranje svih name atributa u dinamičkim tabelama
    function reindexTableRows() {
        // Lista svih tabela koje treba re-indeksirati
        const tableIds = [
            'productsServicesTableBody',
            'pricingTableBody',
            'revenueShareTableBody',
            'suppliersTableBody',
            'targetCustomersTableBody',
            'salesLocationsTableBody',
            'employmentStructureTableBody',
            'businessHistoryTableBody',
            'jobScheduleTableBody',
            'fundingSourcesTableBody',
            'revenueProjectionTableBody',
            'expenseProjectionTableBody'
        ];
        
        tableIds.forEach(tableId => {
            const tbody = document.getElementById(tableId);
            if (!tbody) return;
            
            const rows = tbody.querySelectorAll('tr:not(.category-header)');
            rows.forEach((row, index) => {
                const inputs = row.querySelectorAll('input[name], textarea[name]');
                inputs.forEach(input => {
                    const name = input.name;
                    // Pronađi ime tabele i polje iz name atributa
                    const match = name.match(/^([^\[]+)\[\d+\]\[([^\]]+)\]$/);
                    if (match) {
                        const tableName = match[1];
                        const fieldName = match[2];
                        // Ažuriraj indeks
                        input.name = `${tableName}[${index}][${fieldName}]`;
                    }
                });
            });
        });
    }
    
    function handleSubmit(e) {
        @if($readOnly ?? false)
            e.preventDefault();
            return false;
        @endif
        
        e.preventDefault();
        
        // Re-indeksiraj sve name atribute prije slanja forme
        reindexTableRows();

        if (isOmladinsko) {
            let draftInput = bpForm.querySelector('input[name="save_as_draft"]');
            if (!draftInput) {
                draftInput = document.createElement('input');
                draftInput.type = 'hidden';
                draftInput.name = 'save_as_draft';
                draftInput.value = '1';
                bpForm.appendChild(draftInput);
            }
            const requiredFieldsElements = bpForm.querySelectorAll('[required]');
            requiredFieldsElements.forEach(field => {
                field.removeAttribute('required');
            });
            bpForm.submit();
            return;
        }
        
        const allFilled = checkRequiredFields();
        
        if (allFilled) {
            if (!isFinancesNoticeConfirmed()) {
                if (financesNoticeConfirmWrap) {
                    financesNoticeConfirmWrap.classList.add('has-error');
                    financesNoticeConfirmWrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                alert('Potvrdite da je napomena pročitana prije unosa iznosa podrške (pitanje 22 i dalje).');
                return;
            }

            if (!validatePibField()) {
                const pibField = bpForm.querySelector('input[name="pib"]');
                if (pibField) {
                    pibField.classList.add('error');
                    pibField.focus();
                    pibField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                alert('PIB mora imati tačno 8 cifara.');
                return;
            }

            // Ako su sva polja popunjena, ukloni save_as_draft i pošalji formu
            const draftInput = bpForm.querySelector('input[name="save_as_draft"]');
            if (draftInput) {
                draftInput.remove();
            }
            bpForm.submit();
        } else {
            // Ako nisu sva polja popunjena, dodaj save_as_draft i ukloni required atribute
            let draftInput = bpForm.querySelector('input[name="save_as_draft"]');
            if (!draftInput) {
                draftInput = document.createElement('input');
                draftInput.type = 'hidden';
                draftInput.name = 'save_as_draft';
                draftInput.value = '1';
                bpForm.appendChild(draftInput);
            }

            // Ukloni sve required atribute da bi se omogućilo delimično čuvanje
            const requiredFieldsElements = bpForm.querySelectorAll('[required]');
            requiredFieldsElements.forEach(field => {
                field.removeAttribute('required');
            });

            bpForm.submit();
        }
    }

    if (bpForm && bpSubmitBtn) {
        @if(!($readOnly ?? false))
        // Postavi event listener za klik (samo ako nije readOnly)
        bpSubmitBtn.addEventListener('click', handleSubmit);
        
        bpForm.addEventListener('input', updateSubmitButton);
        bpForm.addEventListener('change', updateSubmitButton);
        
        // Ažuriraj dugme pri učitavanju stranice
        updateSubmitButton();
        @endif
        
        // Q4 company_name label remains the TARGET static text (no dynamic legacy overrides).
        const companyNameLabel = document.getElementById('company_name_label');
        const companyNameLabelTarget = 'Ime i prezime preduzetnice i trgovački naziv za oblik registracije ‘Preduzetnik’, odnosno naziv privrednog društva:';
        if (companyNameLabel) {
            companyNameLabel.textContent = companyNameLabelTarget;
        }

        const pibField = document.getElementById('pib');
        if (pibField) {
            const applicationPib = (pibField.dataset.applicationPib || '').trim();
            if (applicationPib && !pibField.value.trim()) {
                pibField.value = applicationPib;
            }
        }

        toggleRegisteredBusinessFields();
    }

    // Ako čuvanje nije uspjelo zbog validacije, odmah pokaži spisak grešaka
    const bpErrorSummary = document.getElementById('bpErrorSummary');
    if (bpErrorSummary) {
        bpErrorSummary.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

});
</script>
@endsection
