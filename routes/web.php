<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\ArchivedTestCompetitionMarkingController;
use App\Http\Controllers\Admin\ArchivedTestCompetitionRemovalController;
use App\Http\Controllers\Admin\CompetitionOfficialDecisionController;
use App\Http\Controllers\Admin\StandaloneNoticeController;
use App\Http\Controllers\CulturalActivityAdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApplicationProcessController;
use App\Http\Controllers\BusinessPlanController;
use App\Http\Controllers\CanonicalApplicantController;
use App\Http\Controllers\CanonicalTestApplicationPhaseController;
use App\Http\Controllers\CanonicalInvestmentPlanController;
use App\Http\Controllers\CompetitionsController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\CulturalCalendarController;
use App\Http\Controllers\CulturalEditorialDashboardController;
use App\Http\Controllers\CulturalEditorialRequestsController;
use App\Http\Controllers\CulturalEventChangeProposalController;
use App\Http\Controllers\CulturalEventEntryController;
use App\Http\Controllers\CulturalEventEntryOccurrenceController;
use App\Http\Controllers\CulturalLocationController;
use App\Http\Controllers\CulturalCategoryController;
use App\Http\Controllers\CulturalManifestationController;
use App\Http\Controllers\CulturalModeratorDashboardController;
use App\Http\Controllers\CulturalModeratorEventEntryController;
use App\Http\Controllers\CulturalModeratorManifestationController;
use App\Http\Controllers\CulturalModeratorEventEntryOccurrenceController;
use App\Http\Controllers\CulturalModeratorEventChangeProposalController;
use App\Http\Controllers\CulturalModeratorOrganizerContextController;
use App\Http\Controllers\CulturalModeratorRequestController;
use App\Http\Controllers\CulturalModeratorWorkspaceController;
use App\Http\Controllers\CulturalOrganizerController;
use App\Http\Controllers\CulturalOrganizerCreationRequestController;
use App\Http\Controllers\CulturalTagController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\CommissionSessionController;
use App\Http\Controllers\CanonicalOutcomeController;
use App\Http\Controllers\ApplicationOralPresentationController;
use App\Http\Controllers\ApplicationPrigovorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterPublicUnsubscribeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentsController;
use App\Http\Controllers\PublicNoticeContentController;
use App\Http\Controllers\CanonicalAdministrativeController;
use App\Http\Controllers\CanonicalPublicResultController;
use App\Http\Controllers\CanonicalCommissionController;
use App\Http\Controllers\CanonicalSessionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TendersController;
use Illuminate\Support\Facades\Route;

// Učitaj auth rute (za email verifikaciju i sl.)
require __DIR__.'/auth.php';

// Početna stranica (landing/home)
Route::get('/', [HomeController::class, 'index'])->name('home'); // Prikaz početne strane

// Javni sadržaj Obavještenja (FT-004) — bez auth / verified / role middleware
Route::get('/obavjestenja/{notice}/sadrzaj', [PublicNoticeContentController::class, 'show'])
    ->name('notices.public-content');

// CR-015 — javni pregled Kalendara kulture bez prijave. Samo GET pregled.
// Postojeća javna vidljivost ostaje u CulturalPublic*Query. Kreiranje, izmjene,
// moderiranje, uredničko odlučivanje i zahtjevi ostaju u auth + verified grupi.
Route::get('/kalendar-kulture', [CulturalCalendarController::class, 'index'])->name('cultural-calendar.index');
Route::get('/kalendar-kulture/pregled-dogadjaja', [CulturalCalendarController::class, 'events'])->name('cultural-calendar.events');
Route::get('/kalendar-kulture/arhiva-dogadjaja', [CulturalCalendarController::class, 'archive'])->name('cultural-calendar.archive');
Route::get('/kalendar-kulture/manifestacije', [CulturalCalendarController::class, 'manifestations'])->name('cultural-calendar.manifestations');
Route::get('/kalendar-kulture/manifestacije/{manifestacija}', [CulturalCalendarController::class, 'manifestationShow'])->name('cultural-calendar.manifestation');
Route::get('/kalendar-kulture/dogadjaj/{event}', [CulturalCalendarController::class, 'show'])->name('cultural-calendar.show');
Route::get('/kalendar-kulture/dan/{date}', [CulturalCalendarController::class, 'day'])->name('cultural-calendar.day');

// Kanonski MMSP — javni rezultat: samo potpisani primjerak formalne Odluke (KN-SYNC-009)
Route::get('/pozivi/{competition}/rezultat', [CanonicalPublicResultController::class, 'show'])
    ->name('competitions.canonical-result');

// NL-04 — odjava iz Newsletter e-maila (token; bez sesije)
Route::get('/newsletter/odjava/{token}', [NewsletterPublicUnsubscribeController::class, 'show'])
    ->name('newsletter.unsubscribe.public.show');
Route::post('/newsletter/odjava/{token}', [NewsletterPublicUnsubscribeController::class, 'unsubscribe'])
    ->name('newsletter.unsubscribe.public.consume');
Route::get('/newsletter/odjava-potvrda', [NewsletterPublicUnsubscribeController::class, 'done'])
    ->name('newsletter.unsubscribe.public.done');

// Rute za autentikaciju (login/register) - koristi Breeze, Fortify ili custom rješenje
Route::get('/login', [HomeController::class, 'loginForm'])->name('login'); // Forma za login
Route::post('/login', [HomeController::class, 'login']); // Slanje login podataka
Route::middleware('guest')->group(function () {
    Route::get('/register', [HomeController::class, 'registerForm'])->name('register'); // Forma za registraciju
    Route::post('/register', [HomeController::class, 'register'])->middleware('throttle:registration'); // Slanje podataka za registraciju
});

// Name-only self service keeps the remaining profile behind its existing verification gate.
Route::middleware(['auth', 'module_access_restrict', 'mmsp_test_access'])->group(function () {
    Route::get('/profile/name', [\App\Http\Controllers\ProfileController::class, 'editName'])->name('profile.name.edit');
    Route::put('/profile/name', [\App\Http\Controllers\ProfileController::class, 'updateName'])->name('profile.name.update');
});
// Grupe ruta dostupne samo prijavljenim korisnicima
Route::middleware(['auth', 'verified', 'module_access_restrict', 'mmsp_test_access'])->group(function () {
    // Dashboard - profil korisnika nakon prijave
    Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard'); // Prikaz korisničkog panela

    // Profil korisnika
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/crps', [\App\Http\Controllers\ProfileController::class, 'updateForeignBranchCrps'])->name('profile.crps.update');
    Route::put('/profile/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // NL-02 — kanonska Newsletter pretplata (User-bound; bez e-mail SSOT)
    Route::get('/newsletter', [\App\Http\Controllers\NewsletterSubscriptionController::class, 'show'])->name('newsletter.settings');
    Route::post('/newsletter', [\App\Http\Controllers\NewsletterSubscriptionController::class, 'subscribe'])->name('newsletter.subscribe');
    Route::patch('/newsletter', [\App\Http\Controllers\NewsletterSubscriptionController::class, 'update'])->name('newsletter.update');
    Route::post('/newsletter/odjava', [\App\Http\Controllers\NewsletterSubscriptionController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

    require __DIR__.'/identity.php';

    // Biblioteka dokumenata
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::post('/documents/process-for-mega', [DocumentController::class, 'processDocumentsForMega'])->name('documents.process-for-mega');
    Route::get('/documents/temp-download-mega', [DocumentController::class, 'tempDownloadMegaPdf'])->name('documents.temp-download-mega');
    Route::post('/documents/store-mega', [DocumentController::class, 'storeMegaMetadata'])->name('documents.store-mega');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::patch('/documents/{document}/category', [DocumentController::class, 'updateCategory'])->name('documents.update-category');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::get('/documents/status', [DocumentController::class, 'status'])->name('documents.status'); // API za proveru statusa

    // MEGA API endpoints
    Route::post('/api/mega/session', [DocumentController::class, 'getMegaSession'])->name('mega.session');

    // e-Plaćanje — user flow + lokalni Fake Gateway lifecycle
    Route::get('/payments', [PaymentsController::class, 'index'])->name('payments.index');
    Route::post('/payments/pay', [PaymentsController::class, 'pay'])->name('payments.pay'); // legacy stub; no transaction
    Route::get('/payments/deklaracija-prebivalista', [\App\Http\Controllers\PaymentResidentialDeclarationController::class, 'create'])->name('payments.declaration.create');
    Route::post('/payments/deklaracija-prebivalista', [\App\Http\Controllers\PaymentResidentialDeclarationController::class, 'store'])->name('payments.declaration.store');
    Route::get('/payments/iznos', [PaymentsController::class, 'editAmount'])->name('payments.amount.edit');
    Route::post('/payments/iznos', [PaymentsController::class, 'storeAmount'])->name('payments.amount.store');
    Route::get('/payments/pregled', [PaymentsController::class, 'preview'])->name('payments.preview');
    Route::post('/payments/pregled/pokreni', [PaymentsController::class, 'launch'])->name('payments.launch');
    Route::post('/payments/odustani', [PaymentsController::class, 'abandon'])->name('payments.abandon');
    Route::get('/payments/istorija', [PaymentsController::class, 'history'])->name('payments.history');
    Route::get('/payments/transakcije/{payment_transaction}', [PaymentsController::class, 'result'])->name('payments.result');
    Route::get('/payments/transakcije/{payment_transaction}/potvrda', [PaymentsController::class, 'downloadConfirmation'])->name('payments.confirmation.pdf');
    Route::get('/payments/simulator/{payment_transaction}', [\App\Http\Controllers\FakePaymentGatewayController::class, 'show'])
        ->middleware('signed')
        ->name('payments.fake.show');
    Route::post('/payments/simulator/{payment_transaction}/{outcome}', [\App\Http\Controllers\FakePaymentGatewayController::class, 'simulate'])
        ->middleware('signed')
        ->whereIn('outcome', ['successful', 'failed', 'cancelled'])
        ->name('payments.fake.simulate');
    Route::get('/payments/{payment_type}/start', [PaymentsController::class, 'start'])->name('payments.start');
    Route::post('/payments/{payment_type}/racun', [PaymentsController::class, 'storeAccount'])->name('payments.account.store');

    // Modul za konkurse (žensko/omladinsko preduzetništvo)
    Route::get('/competitions', [CompetitionsController::class, 'index'])->name('competitions.index'); // Lista konkursa
    Route::get('/competitions/guide/pdf', function () {
        $filename = 'uputstvo-zensko-preduzetnistvo.pdf';
        $candidatePaths = [
            public_path('pdf/'.$filename),
            storage_path('app/public/pdf/'.$filename),
            storage_path('app/public/documents/'.$filename),
        ];

        foreach ($candidatePaths as $path) {
            if (is_file($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$filename.'"',
                ]);
            }
        }

        abort(404, 'PDF uputstvo nije pronađeno.');
    })->name('competitions.guide.pdf');
    Route::get('/competitions/youth/guide/pdf', function () {
        $filename = 'uputstvo-omladinsko-preduzetnistvo.pdf';
        $candidatePaths = [
            public_path('pdf/'.$filename),
            storage_path('app/public/pdf/'.$filename),
            storage_path('app/public/documents/'.$filename),
        ];

        foreach ($candidatePaths as $path) {
            if (is_file($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$filename.'"',
                ]);
            }
        }

        abort(404, 'PDF uputstvo nije pronađeno.');
    })->name('competitions.youth-guide.pdf');
    Route::get('/competitions/mmsp/guide/pdf', function () {
        $filename = 'uputstvo-mmsp-preduzetnistvo.pdf';
        $candidatePaths = [
            public_path('pdf/'.$filename),
            storage_path('app/public/pdf/'.$filename),
            storage_path('app/public/documents/'.$filename),
        ];

        foreach ($candidatePaths as $path) {
            if (is_file($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$filename.'"',
                ]);
            }
        }

        abort(404, 'PDF uputstvo nije pronađeno.');
    })->name('competitions.mmsp-guide.pdf');
    // Arhiva konkursa (mora biti pre rute sa parametrom)
    Route::middleware('role:admin,konkurs_admin,komisija')->group(function () {
        Route::get('/competitions/archive', [AdminController::class, 'competitionsArchive'])->name('competitions.archive');
    });
    Route::get('/competitions/{competition}', [CompetitionsController::class, 'show'])->name('competitions.show'); // Detalji konkursa

    // Modul za tendersku dokumentaciju
    Route::get('/tenders', [TendersController::class, 'index'])->name('tenders.index'); // Lista tendera
    Route::get('/tenders/{id}', [TendersController::class, 'show'])->name('tenders.show'); // Detalji tendera
    Route::post('/tenders/purchase', [TendersController::class, 'purchase'])->name('tenders.purchase'); // Otkup tenderske dokumentacije

    // TS-001 — zahtjev za kreiranje Organizatora (registrovani korisnik; ne kreira entitet)
    Route::get('/kalendar-kulture/zahtjev-organizator', [CulturalOrganizerCreationRequestController::class, 'create'])
        ->name('cultural-organizer-creation-requests.create');
    Route::post('/kalendar-kulture/zahtjev-organizator', [CulturalOrganizerCreationRequestController::class, 'store'])
        ->name('cultural-organizer-creation-requests.store');

    // TS-001 — portal pristup (kk_admin ili aktivni Moderator aktivnog Org) — PO-ORG-04
    Route::middleware('cultural.portal')->group(function () {
        Route::get('/kalendar-kulture/moderatorski-rad', [CulturalModeratorWorkspaceController::class, 'index'])
            ->name('cultural-moderator-workspace.index');
        Route::get('/kalendar-kulture/organizatori/{organizatori}/zahtjev-moderator', [CulturalModeratorRequestController::class, 'create'])
            ->name('cultural-moderator-requests.create');
        Route::post('/kalendar-kulture/organizatori/{organizatori}/zahtjev-moderator', [CulturalModeratorRequestController::class, 'store'])
            ->name('cultural-moderator-requests.store');
    });

    // TS-010.1 — Moderator Draft tok + aktivni Organizator kontekst
    // TS-010.6 — Moderator Dashboard (DM-01–DM-03)
    Route::middleware(['cultural.portal', 'cultural.moderator'])->group(function () {
        Route::post('/kalendar-kulture/moderatorski-rad/kontekst', [CulturalModeratorOrganizerContextController::class, 'update'])
            ->name('cultural-moderator-context.update');

        Route::get('/kalendar-kulture/moderatorska-radna-tabla', [CulturalModeratorDashboardController::class, 'index'])
            ->name('cultural-moderator-dashboard.index');

        Route::get('/kalendar-kulture/moderatorski-dogadjaji', [CulturalModeratorEventEntryController::class, 'index'])
            ->name('cultural-moderator-events.index');
        Route::get('/kalendar-kulture/moderatorski-dogadjaji/create', [CulturalModeratorEventEntryController::class, 'create'])
            ->name('cultural-moderator-events.create');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji', [CulturalModeratorEventEntryController::class, 'store'])
            ->name('cultural-moderator-events.store');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/raspored/pregled', [CulturalModeratorEventEntryController::class, 'previewSchedule'])
            ->name('cultural-moderator-events.schedule.preview');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/raspored/potvrdi', [CulturalModeratorEventEntryController::class, 'confirmSchedule'])
            ->name('cultural-moderator-events.schedule.confirm');
        Route::get('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/edit', [CulturalModeratorEventEntryController::class, 'edit'])
            ->name('cultural-moderator-events.edit');
        Route::match(['post', 'put'], '/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/draft-stash', [CulturalModeratorEventEntryController::class, 'stashDraftEdit'])
            ->name('cultural-moderator-events.draft-stash');
        Route::get('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/draft-stash/cover', [CulturalModeratorEventEntryController::class, 'previewDraftEditCover'])
            ->name('cultural-moderator-events.draft-stash.cover');
        Route::put('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}', [CulturalModeratorEventEntryController::class, 'update'])
            ->name('cultural-moderator-events.update');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/submit', [CulturalModeratorEventEntryController::class, 'submit'])
            ->name('cultural-moderator-events.submit');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/featured-proposal', [CulturalModeratorEventEntryController::class, 'proposeFeatured'])
            ->name('cultural-moderator-events.featured-proposal');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/featured-proposal/withdraw', [CulturalModeratorEventEntryController::class, 'withdrawFeaturedProposal'])
            ->name('cultural-moderator-events.featured-proposal.withdraw');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/cancel', [CulturalModeratorEventEntryController::class, 'cancel'])
            ->name('cultural-moderator-events.cancel');

        // 6B-02 — Moderator Manifestacije
        Route::get('/kalendar-kulture/moderatorske-manifestacije', [CulturalModeratorManifestationController::class, 'index'])
            ->name('cultural-moderator-manifestations.index');
        Route::get('/kalendar-kulture/moderatorske-manifestacije/create', [CulturalModeratorManifestationController::class, 'create'])
            ->name('cultural-moderator-manifestations.create');
        Route::post('/kalendar-kulture/moderatorske-manifestacije', [CulturalModeratorManifestationController::class, 'store'])
            ->name('cultural-moderator-manifestations.store');
        Route::get('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}/edit', [CulturalModeratorManifestationController::class, 'edit'])
            ->name('cultural-moderator-manifestations.edit');
        Route::put('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}', [CulturalModeratorManifestationController::class, 'update'])
            ->name('cultural-moderator-manifestations.update');
        Route::post('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}/submit', [CulturalModeratorManifestationController::class, 'submit'])
            ->name('cultural-moderator-manifestations.submit');
        Route::post('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}/cancel', [CulturalModeratorManifestationController::class, 'cancel'])
            ->name('cultural-moderator-manifestations.cancel');
        Route::post('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}/dogadjaji/link', [CulturalModeratorManifestationController::class, 'linkEvent'])
            ->name('cultural-moderator-manifestations.events.link');
        Route::post('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}/dogadjaji/unlink', [CulturalModeratorManifestationController::class, 'unlinkEvent'])
            ->name('cultural-moderator-manifestations.events.unlink');
        Route::post('/kalendar-kulture/moderatorske-manifestacije/{moderator_manifestacija}/dogadjaji/move', [CulturalModeratorManifestationController::class, 'moveEvent'])
            ->name('cultural-moderator-manifestations.events.move');

        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja', [CulturalModeratorEventEntryOccurrenceController::class, 'store'])
            ->name('cultural-moderator-events.occurrences.store');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/generisi', [CulturalModeratorEventEntryOccurrenceController::class, 'generate'])
            ->name('cultural-moderator-events.occurrences.generate');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/potvrdi', [CulturalModeratorEventEntryOccurrenceController::class, 'confirm'])
            ->name('cultural-moderator-events.occurrences.confirm');
        Route::put('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/{odrzavanje}', [CulturalModeratorEventEntryOccurrenceController::class, 'update'])
            ->name('cultural-moderator-events.occurrences.update');
        Route::delete('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/{odrzavanje}', [CulturalModeratorEventEntryOccurrenceController::class, 'destroy'])
            ->name('cultural-moderator-events.occurrences.destroy');

        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/{odrzavanje}/postpone', [CulturalModeratorEventEntryOccurrenceController::class, 'postpone'])
            ->name('cultural-moderator-events.occurrences.postpone');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/{odrzavanje}/cancel', [CulturalModeratorEventEntryOccurrenceController::class, 'cancel'])
            ->name('cultural-moderator-events.occurrences.cancel');
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/odrzavanja/{odrzavanje}/resume', [CulturalModeratorEventEntryOccurrenceController::class, 'resume'])
            ->name('cultural-moderator-events.occurrences.resume');

        // TS-010.3a — Prijedlog izmjene (Moderator)
        Route::post('/kalendar-kulture/moderatorski-dogadjaji/{moderator_dogadjaj}/prijedlog-izmjene', [CulturalModeratorEventChangeProposalController::class, 'store'])
            ->name('cultural-moderator-proposals.store');
        Route::get('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/edit', [CulturalModeratorEventChangeProposalController::class, 'edit'])
            ->name('cultural-moderator-proposals.edit');
        Route::put('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}', [CulturalModeratorEventChangeProposalController::class, 'update'])
            ->name('cultural-moderator-proposals.update');
        Route::post('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/submit', [CulturalModeratorEventChangeProposalController::class, 'submit'])
            ->name('cultural-moderator-proposals.submit');
        Route::post('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/withdraw', [CulturalModeratorEventChangeProposalController::class, 'withdraw'])
            ->name('cultural-moderator-proposals.withdraw');

        // TS-010.3b — Occurrence ops na prijedlogu (Moderator)
        Route::post('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/odrzavanja', [CulturalModeratorEventChangeProposalController::class, 'storeOccurrence'])
            ->name('cultural-moderator-proposals.occurrences.store');
        Route::put('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/odrzavanja-kanonski/{odrzavanje}', [CulturalModeratorEventChangeProposalController::class, 'updateCanonicalOccurrence'])
            ->name('cultural-moderator-proposals.occurrences.update-canonical');
        Route::put('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/odrzavanja/{operacija}', [CulturalModeratorEventChangeProposalController::class, 'updateOccurrenceOp'])
            ->name('cultural-moderator-proposals.occurrences.update');
        Route::delete('/kalendar-kulture/moderatorski-prijedlozi/{prijedlog}/odrzavanja/{operacija}', [CulturalModeratorEventChangeProposalController::class, 'destroyOccurrenceOp'])
            ->name('cultural-moderator-proposals.occurrences.destroy');
    });

    // Administracija događaja i kataloga lokacija (samo KK administrator / Urednik)
    Route::middleware('role:kk_admin')->group(function () {
        // TS-010.2 / TS-010.3a — Urednik Dashboard / Inbox (DU-01–DU-05)
        Route::get('/kalendar-kulture/urednicki-rad', [CulturalEditorialDashboardController::class, 'index'])
            ->name('cultural-editorial-dashboard.index');

        // UX: objedinjeni entrypoint Zahtjevi (Org + Mod liste; decision routes KEEP)
        Route::get('/kalendar-kulture/zahtjevi', [CulturalEditorialRequestsController::class, 'index'])
            ->name('cultural-editorial-requests.index');

        // TS-010.3a — Prijedlozi izmjene (Urednik)
        Route::get('/kalendar-kulture/prijedlozi-izmjene', [CulturalEventChangeProposalController::class, 'index'])
            ->name('cultural-event-change-proposals.index');
        Route::get('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}', [CulturalEventChangeProposalController::class, 'show'])
            ->name('cultural-event-change-proposals.show');
        Route::get('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/edit', [CulturalEventChangeProposalController::class, 'edit'])
            ->name('cultural-event-change-proposals.edit');
        Route::put('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}', [CulturalEventChangeProposalController::class, 'update'])
            ->name('cultural-event-change-proposals.update');
        Route::post('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/start-review', [CulturalEventChangeProposalController::class, 'startReview'])
            ->name('cultural-event-change-proposals.start-review');
        Route::post('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/approve', [CulturalEventChangeProposalController::class, 'approve'])
            ->name('cultural-event-change-proposals.approve');
        Route::post('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/return', [CulturalEventChangeProposalController::class, 'returnToDraft'])
            ->name('cultural-event-change-proposals.return');

        // TS-010.3b — Occurrence ops na prijedlogu (Urednik)
        Route::post('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/odrzavanja', [CulturalEventChangeProposalController::class, 'storeOccurrence'])
            ->name('cultural-event-change-proposals.occurrences.store');
        Route::put('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/odrzavanja-kanonski/{odrzavanje}', [CulturalEventChangeProposalController::class, 'updateCanonicalOccurrence'])
            ->name('cultural-event-change-proposals.occurrences.update-canonical');
        Route::put('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/odrzavanja/{operacija}', [CulturalEventChangeProposalController::class, 'updateOccurrenceOp'])
            ->name('cultural-event-change-proposals.occurrences.update');
        Route::delete('/kalendar-kulture/prijedlozi-izmjene/{prijedlog}/odrzavanja/{operacija}', [CulturalEventChangeProposalController::class, 'destroyOccurrenceOp'])
            ->name('cultural-event-change-proposals.occurrences.destroy');

        // Sprint 3A.2 — kanonski Draft UI (CulturalEventEntry); nije TS-010 / nije legacy CRUD
        Route::get('/kalendar-kulture/kanonski-dogadjaji', [CulturalEventEntryController::class, 'index'])
            ->name('cultural-event-entries.index');
        Route::get('/kalendar-kulture/kanonski-dogadjaji/create', [CulturalEventEntryController::class, 'create'])
            ->name('cultural-event-entries.create');
        Route::post('/kalendar-kulture/kanonski-dogadjaji', [CulturalEventEntryController::class, 'store'])
            ->name('cultural-event-entries.store');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/raspored/pregled', [CulturalEventEntryController::class, 'previewSchedule'])
            ->name('cultural-event-entries.schedule.preview');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/raspored/potvrdi', [CulturalEventEntryController::class, 'confirmSchedule'])
            ->name('cultural-event-entries.schedule.confirm');
        Route::get('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/edit', [CulturalEventEntryController::class, 'edit'])
            ->name('cultural-event-entries.edit');
        Route::match(['post', 'put'], '/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/draft-stash', [CulturalEventEntryController::class, 'stashDraftEdit'])
            ->name('cultural-event-entries.draft-stash');
        Route::get('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/draft-stash/cover', [CulturalEventEntryController::class, 'previewDraftEditCover'])
            ->name('cultural-event-entries.draft-stash.cover');
        Route::put('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}', [CulturalEventEntryController::class, 'update'])
            ->name('cultural-event-entries.update');
        Route::delete('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}', [CulturalEventEntryController::class, 'destroy'])
            ->name('cultural-event-entries.destroy');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/submit', [CulturalEventEntryController::class, 'submit'])
            ->name('cultural-event-entries.submit');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/approve', [CulturalEventEntryController::class, 'approve'])
            ->name('cultural-event-entries.approve');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/publish', [CulturalEventEntryController::class, 'publish'])
            ->name('cultural-event-entries.publish');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/return', [CulturalEventEntryController::class, 'returnToDraft'])
            ->name('cultural-event-entries.return');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/reject', [CulturalEventEntryController::class, 'reject'])
            ->name('cultural-event-entries.reject');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/cancel', [CulturalEventEntryController::class, 'cancel'])
            ->name('cultural-event-entries.cancel');
        Route::put('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/cancellation-reason', [CulturalEventEntryController::class, 'updateCancellationReason'])
            ->name('cultural-event-entries.cancellation-reason');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/featured', [CulturalEventEntryController::class, 'updateFeatured'])
            ->name('cultural-event-entries.featured');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/featured-queue/remove', [CulturalEventEntryController::class, 'removeFromFeaturedQueue'])
            ->name('cultural-event-entries.featured-queue.remove');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/featured-proposal/decision', [CulturalEventEntryController::class, 'decideFeaturedProposal'])
            ->name('cultural-event-entries.featured-proposal.decision');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/link-organizer', [CulturalEventEntryController::class, 'linkOrganizer'])
            ->name('cultural-event-entries.link-organizer');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja', [CulturalEventEntryOccurrenceController::class, 'store'])
            ->name('cultural-event-entries.occurrences.store');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/generisi', [CulturalEventEntryOccurrenceController::class, 'generate'])
            ->name('cultural-event-entries.occurrences.generate');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/potvrdi', [CulturalEventEntryOccurrenceController::class, 'confirm'])
            ->name('cultural-event-entries.occurrences.confirm');
        Route::put('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/{odrzavanje}', [CulturalEventEntryOccurrenceController::class, 'update'])
            ->name('cultural-event-entries.occurrences.update');
        Route::delete('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/{odrzavanje}', [CulturalEventEntryOccurrenceController::class, 'destroy'])
            ->name('cultural-event-entries.occurrences.destroy');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/{odrzavanje}/postpone', [CulturalEventEntryOccurrenceController::class, 'postpone'])
            ->name('cultural-event-entries.occurrences.postpone');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/{odrzavanje}/cancel', [CulturalEventEntryOccurrenceController::class, 'cancel'])
            ->name('cultural-event-entries.occurrences.cancel');
        Route::post('/kalendar-kulture/kanonski-dogadjaji/{kanonski_dogadjaj}/odrzavanja/{odrzavanje}/resume', [CulturalEventEntryOccurrenceController::class, 'resume'])
            ->name('cultural-event-entries.occurrences.resume');

        // 6B-02 — Urednik Manifestacije
        Route::get('/kalendar-kulture/kanonske-manifestacije', [CulturalManifestationController::class, 'index'])
            ->name('cultural-manifestations.index');
        Route::get('/kalendar-kulture/kanonske-manifestacije/create', [CulturalManifestationController::class, 'create'])
            ->name('cultural-manifestations.create');
        Route::post('/kalendar-kulture/kanonske-manifestacije', [CulturalManifestationController::class, 'store'])
            ->name('cultural-manifestations.store');
        Route::get('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/edit', [CulturalManifestationController::class, 'edit'])
            ->name('cultural-manifestations.edit');
        Route::put('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}', [CulturalManifestationController::class, 'update'])
            ->name('cultural-manifestations.update');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/submit', [CulturalManifestationController::class, 'submit'])
            ->name('cultural-manifestations.submit');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/return', [CulturalManifestationController::class, 'returnToRevision'])
            ->name('cultural-manifestations.return');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/publish', [CulturalManifestationController::class, 'publish'])
            ->name('cultural-manifestations.publish');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/cancel', [CulturalManifestationController::class, 'cancel'])
            ->name('cultural-manifestations.cancel');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/dogadjaji/link', [CulturalManifestationController::class, 'linkEvent'])
            ->name('cultural-manifestations.events.link');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/dogadjaji/unlink', [CulturalManifestationController::class, 'unlinkEvent'])
            ->name('cultural-manifestations.events.unlink');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/dogadjaji/izdvoji', [CulturalManifestationController::class, 'detachUnpublishedEvent'])
            ->name('cultural-manifestations.events.detach');
        Route::post('/kalendar-kulture/kanonske-manifestacije/{kanonska_manifestacija}/dogadjaji/move', [CulturalManifestationController::class, 'moveEvent'])
            ->name('cultural-manifestations.events.move');

        Route::resource('/kalendar-kulture/lokacije', CulturalLocationController::class)
            ->except(['show', 'destroy'])
            ->parameters(['lokacije' => 'lokacije'])
            ->names('cultural-locations');
        Route::post('/kalendar-kulture/lokacije/{lokacije}/deactivate', [CulturalLocationController::class, 'deactivate'])
            ->name('cultural-locations.deactivate');
        Route::post('/kalendar-kulture/lokacije/{lokacije}/activate', [CulturalLocationController::class, 'activate'])
            ->name('cultural-locations.activate');

        Route::resource('/kalendar-kulture/kategorije', CulturalCategoryController::class)
            ->except(['show', 'destroy'])
            ->parameters(['kategorije' => 'kategorije'])
            ->names('cultural-categories');
        Route::post('/kalendar-kulture/kategorije/{kategorije}/deactivate', [CulturalCategoryController::class, 'deactivate'])
            ->name('cultural-categories.deactivate');
        Route::post('/kalendar-kulture/kategorije/{kategorije}/activate', [CulturalCategoryController::class, 'activate'])
            ->name('cultural-categories.activate');

        Route::resource('/kalendar-kulture/oznake', CulturalTagController::class)
            ->except(['show', 'destroy'])
            ->parameters(['oznake' => 'oznake'])
            ->names('cultural-tags');
        Route::post('/kalendar-kulture/oznake/{oznake}/deactivate', [CulturalTagController::class, 'deactivate'])
            ->name('cultural-tags.deactivate');
        Route::post('/kalendar-kulture/oznake/{oznake}/activate', [CulturalTagController::class, 'activate'])
            ->name('cultural-tags.activate');

        // TS-001 — Organizatori i uredničke odluke
        Route::get('/kalendar-kulture/organizatori', [CulturalOrganizerController::class, 'index'])
            ->name('cultural-organizers.index');
        Route::get('/kalendar-kulture/organizatori/{organizatori}/edit', [CulturalOrganizerController::class, 'edit'])
            ->name('cultural-organizers.edit');
        Route::put('/kalendar-kulture/organizatori/{organizatori}', [CulturalOrganizerController::class, 'update'])
            ->name('cultural-organizers.update');
        Route::post('/kalendar-kulture/organizatori/{organizatori}/deactivate', [CulturalOrganizerController::class, 'deactivate'])
            ->name('cultural-organizers.deactivate');

        Route::get('/kalendar-kulture/zahtjevi-organizator', [CulturalOrganizerCreationRequestController::class, 'index'])
            ->name('cultural-organizer-creation-requests.index');
        Route::get('/kalendar-kulture/zahtjevi-organizator/{zahtjev}', [CulturalOrganizerCreationRequestController::class, 'show'])
            ->name('cultural-organizer-creation-requests.show');
        Route::post('/kalendar-kulture/zahtjevi-organizator/{zahtjev}/approve', [CulturalOrganizerCreationRequestController::class, 'approve'])
            ->name('cultural-organizer-creation-requests.approve');
        Route::post('/kalendar-kulture/zahtjevi-organizator/{zahtjev}/reject', [CulturalOrganizerCreationRequestController::class, 'reject'])
            ->name('cultural-organizer-creation-requests.reject');
        Route::post('/kalendar-kulture/zahtjevi-organizator/{zahtjev}/dismiss', [CulturalOrganizerCreationRequestController::class, 'dismiss'])
            ->name('cultural-organizer-creation-requests.dismiss');

        Route::get('/kalendar-kulture/zahtjevi-moderator', [CulturalModeratorRequestController::class, 'index'])
            ->name('cultural-moderator-requests.index');
        Route::get('/kalendar-kulture/zahtjevi-moderator/{zahtjev}', [CulturalModeratorRequestController::class, 'show'])
            ->name('cultural-moderator-requests.show');
        Route::post('/kalendar-kulture/zahtjevi-moderator/{zahtjev}/approve', [CulturalModeratorRequestController::class, 'approve'])
            ->name('cultural-moderator-requests.approve');
        Route::post('/kalendar-kulture/zahtjevi-moderator/{zahtjev}/reject', [CulturalModeratorRequestController::class, 'reject'])
            ->name('cultural-moderator-requests.reject');
        Route::post('/kalendar-kulture/zahtjevi-moderator/{zahtjev}/dismiss', [CulturalModeratorRequestController::class, 'dismiss'])
            ->name('cultural-moderator-requests.dismiss');
    });

    // --- DOPUNA: RUTE ZA PORTAL ŽENSKOG PREDUZETNIŠTVA ---

    // Prijava na konkurs (ApplicationController)
    Route::post('/competitions/{competition}/apply/start', [ApplicationController::class, 'start'])->name('applications.start');
    Route::get('/competitions/{competition}/apply', [ApplicationController::class, 'create'])->name('applications.create'); // Prikaz forme za prijavu
    Route::post('/competitions/{competition}/apply', [ApplicationController::class, 'store'])->name('applications.store'); // Snimi prijavu
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show'); // Prikaz detalja prijave
    Route::get('/competitions/{competition}/youth-final-ranking', [EvaluationController::class, 'youthFinalRankingForApplicant'])->name('applications.youth-final-ranking');
    Route::get('/competitions/{competition}/mmsp-final-ranking', [EvaluationController::class, 'mmspFinalRankingForApplicant'])->name('applications.mmsp-final-ranking');
    Route::post('/applications/{application}/prigovor', [ApplicationPrigovorController::class, 'store'])->name('applications.prigovor.store');
    Route::post('/applications/{application}/complaint', [ApplicationProcessController::class, 'submitComplaint'])->name('applications.complaint');
    // Kanonski MMSP — status provjere potpunosti i prigovor podnosioca (KN-SYNC-014)
    Route::get('/applications/{application}/provjera-potpunosti', [ApplicationProcessController::class, 'applicantStatus'])->name('applications.canonical-review.show');
    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy'); // Brisanje prijave
    Route::post('/applications/{application}/submit', [ApplicationController::class, 'submit'])->name('applications.final-submit'); // Konačno podnošenje prijave
    Route::post('/applications/{application}/upload', [ApplicationController::class, 'uploadDocument'])->name('applications.upload'); // Upload dokumenata
    Route::get('/applications/{application}/documents/{document}/view', [ApplicationController::class, 'viewDocument'])->name('applications.document.view'); // Pregled dokumenta
    Route::get('/applications/{application}/documents/{document}/download', [ApplicationController::class, 'downloadDocument'])->name('applications.document.download'); // Download dokumenta
    Route::delete('/applications/{application}/documents/{document}', [ApplicationController::class, 'destroyDocument'])->name('applications.document.destroy'); // Brisanje dokumenta
    Route::get('/applications/{application}/status', [ApplicationController::class, 'status'])->name('applications.status'); // Prikaz statusa prijave

    // Biznis plan (BusinessPlanController)
    Route::get('/applications/{application}/business-plan', [BusinessPlanController::class, 'create'])->name('applications.business-plan.create'); // Prikaz forme za biznis plan
    Route::post('/applications/{application}/business-plan', [BusinessPlanController::class, 'store'])->name('applications.business-plan.store'); // Snimi biznis plan

    // Kanonski MMSP Obrazac P2 — vrsta subvencije + finansijski okvir ulaganja (KN-SYNC-008A)
    Route::get('/applications/{application}/plan-ulaganja', [CanonicalInvestmentPlanController::class, 'edit'])->name('applications.canonical-p2.edit');
    Route::put('/applications/{application}/plan-ulaganja', [CanonicalInvestmentPlanController::class, 'update'])->name('applications.canonical-p2.update');

    // Kanonski MMSP — pravna forma, Obrazac P1a/P1b i prilozi čl.14 (KN-SYNC-015)
    Route::get('/competitions/{competition}/kanonska-prijava', [CanonicalApplicantController::class, 'legalForm'])->name('applications.canonical.legal-form');
    Route::post('/competitions/{competition}/kanonska-prijava', [CanonicalApplicantController::class, 'start'])->name('applications.canonical.start');
    Route::get('/applications/{application}/obrazac-p1', [CanonicalApplicantController::class, 'editP1'])->name('applications.canonical-p1.edit');
    Route::put('/applications/{application}/obrazac-p1', [CanonicalApplicantController::class, 'updateP1'])->name('applications.canonical-p1.update');
    Route::get('/applications/{application}/prilozi', [CanonicalApplicantController::class, 'documents'])->name('applications.canonical-documents.index');

    // Evaluacija prijava (EvaluationController, dostupno komisiji/evaluatorima)
    Route::middleware('role:komisija')->group(function () {
        Route::prefix('evaluation')->name('evaluation.')->group(function () {
            Route::get('/', [EvaluationController::class, 'index'])->name('index');
            Route::post('/applications/{application}', [EvaluationController::class, 'store'])->name('store');
            Route::get('/applications/{application}/show', [EvaluationController::class, 'show'])->name('show');
            Route::post('/applications/{application}/eliminatory', [EvaluationController::class, 'storeEliminatory'])->name('eliminatory.store');
            Route::post('/applications/{application}/eliminatory/confirm', [EvaluationController::class, 'confirmEliminatory'])->name('eliminatory.confirm');
            Route::post('/applications/{application}/prigovor/decide', [EvaluationController::class, 'decidePrigovor'])->name('prigovor.decide');
            Route::post('/applications/{application}/prigovor/correct-107-mapping', [EvaluationController::class, 'correctYouth107PrigovorMapping'])->name('prigovor.correct-107-mapping');
            Route::post('/applications/{application}/completeness', [ApplicationProcessController::class, 'recordCompleteness'])->name('completeness');
            Route::post('/applications/{application}/complaints/{complaint}/decision', [ApplicationProcessController::class, 'decideComplaint'])->name('complaint-decision');
            // Kanonski MMSP — provjera potpunosti nad zamrznutim dosijeom i odluka o prigovoru (KN-SYNC-014)
            Route::get('/competitions/{competition}/canonical-review', [ApplicationProcessController::class, 'commissionIndex'])->name('canonical-review.index');
            Route::get('/applications/{application}/canonical-review', [ApplicationProcessController::class, 'commissionShow'])->name('canonical-review.show');
            // Rute za predsjednika komisije
            Route::post('/applications/{application}/decision', [EvaluationController::class, 'storeDecision'])->name('store-decision');
            Route::post('/applications/{application}/youth-allocation-draft', [EvaluationController::class, 'storeYouthAllocationDraft'])->name('youth-allocation-draft');
            Route::post('/competitions/{competition}/youth-equal-score-round', [EvaluationController::class, 'storeYouthEqualScoreRound'])->name('youth-equal-score-round');
            Route::post('/competitions/{competition}/youth-equal-score-rounds/{round}/lock', [EvaluationController::class, 'lockYouthEqualScoreRound'])->name('youth-equal-score-round.lock');
            Route::post('/competitions/{competition}/youth-allocation-list', [EvaluationController::class, 'confirmYouthAllocationList'])->name('youth-allocation-list');
            Route::get('/youth/{competition}/ranking', [EvaluationController::class, 'youthRanking'])->name('youth-ranking');
            Route::get('/mmsp/{competition}/ranking', [EvaluationController::class, 'mmspRanking'])->name('mmsp-ranking');
            Route::get('/youth/{competition}/decision', [EvaluationController::class, 'youthDecision'])->name('youth-decision');
            Route::post('/youth/{competition}/decision', [EvaluationController::class, 'generateYouthDecision'])->name('youth-decision.generate');
            Route::get('/youth/{competition}/decision/download', [EvaluationController::class, 'downloadYouthDecision'])->name('youth-decision.download');
            Route::post('/applications/{application}/sign', [EvaluationController::class, 'signDecision'])->name('sign-decision');
            // Kanonski MMSP — sjednice Komisije: redovna, intervju, treća sjednica (KN-SYNC-013)
            Route::get('/competitions/{competition}/canonical-sessions', [CanonicalSessionController::class, 'show'])->name('canonical-sessions.show');
            Route::post('/competitions/{competition}/canonical-sessions', [CanonicalSessionController::class, 'record'])->name('canonical-sessions.record');
            Route::post('/competitions/{competition}/canonical-sessions/{session}/attendance', [CanonicalSessionController::class, 'updateAttendance'])->name('canonical-sessions.attendance');
            Route::post('/competitions/{competition}/canonical-sessions/{session}/confirm', [CanonicalSessionController::class, 'confirm'])->name('canonical-sessions.confirm');
            // Kanonski MMSP — treća sjednica: ishod, iznosi, jednak rang, potpisi 3/3 (KN-SYNC-008)
            Route::get('/competitions/{competition}/canonical-outcome', [CanonicalOutcomeController::class, 'show'])->name('canonical-outcome.show');
            Route::post('/competitions/{competition}/canonical-outcome/applications/{application}', [CanonicalOutcomeController::class, 'storeDraft'])->name('canonical-outcome.draft');
            Route::post('/competitions/{competition}/canonical-outcome/confirm', [CanonicalOutcomeController::class, 'confirm'])->name('canonical-outcome.confirm');
            Route::post('/competitions/{competition}/canonical-outcome/sign', [CanonicalOutcomeController::class, 'sign'])->name('canonical-outcome.sign');
            Route::post('/competitions/{competition}/canonical-outcome/ties', [CanonicalOutcomeController::class, 'proposeTie'])->name('canonical-outcome.tie.propose');
            Route::post('/competitions/{competition}/canonical-outcome/ties/{resolution}/vote', [CanonicalOutcomeController::class, 'voteTie'])->name('canonical-outcome.tie.vote');
            Route::get('/competitions/{competition}/mmsp-decision', [\App\Http\Controllers\MmspDecisionController::class, 'show'])->name('mmsp-decision');
            Route::post('/competitions/{competition}/mmsp-decision', [\App\Http\Controllers\MmspDecisionController::class, 'generate'])->name('mmsp-decision.generate');
            Route::get('/competitions/{competition}/mmsp-decision/download', [\App\Http\Controllers\MmspDecisionController::class, 'download'])->name('mmsp-decision.download');
            Route::post('/competitions/{competition}/mmsp-decision/close', [\App\Http\Controllers\MmspDecisionController::class, 'close'])->name('mmsp-decision.close');
            // Kanonski MMSP — finalizacija Predloga, predaja Sekretarijatu, zatvaranje (KN-SYNC-009)
            Route::get('/competitions/{competition}/canonical-administrative', [CanonicalAdministrativeController::class, 'commission'])->name('canonical-administrative.show');
            Route::post('/competitions/{competition}/canonical-administrative/predlog/finalize', [CanonicalAdministrativeController::class, 'finalizePredlog'])->name('canonical-administrative.predlog.finalize');
            Route::post('/competitions/{competition}/canonical-administrative/handoff', [CanonicalAdministrativeController::class, 'handOff'])->name('canonical-administrative.handoff');
            Route::post('/competitions/{competition}/canonical-administrative/close', [CanonicalAdministrativeController::class, 'close'])->name('canonical-administrative.close');
        });

        Route::get('/competitions/{competition}/commission-sessions/first', [CommissionSessionController::class, 'editFirst'])->name('commission-sessions.first.edit');
        Route::post('/competitions/{competition}/commission-sessions/first', [CommissionSessionController::class, 'storeFirst'])->name('commission-sessions.first.store');
        Route::put('/competitions/{competition}/commission-sessions/first', [CommissionSessionController::class, 'updateFirst'])->name('commission-sessions.first.update');
        Route::post('/competitions/{competition}/commission-sessions/first/confirm', [CommissionSessionController::class, 'confirmFirst'])->name('commission-sessions.first.confirm');
        Route::get('/competitions/{competition}/commission-sessions/second', [CommissionSessionController::class, 'editSecond'])->name('commission-sessions.second.edit');
        Route::post('/competitions/{competition}/commission-sessions/second', [CommissionSessionController::class, 'storeSecond'])->name('commission-sessions.second.store');
        Route::put('/competitions/{competition}/commission-sessions/second', [CommissionSessionController::class, 'updateSecond'])->name('commission-sessions.second.update');
        Route::post('/competitions/{competition}/commission-sessions/second/confirm', [CommissionSessionController::class, 'confirmSecond'])->name('commission-sessions.second.confirm');
        Route::get('/competitions/{competition}/commission-sessions/second/orals/{application}', [ApplicationOralPresentationController::class, 'edit'])->name('commission-sessions.oral.edit');
        Route::post('/competitions/{competition}/commission-sessions/second/orals/{application}', [ApplicationOralPresentationController::class, 'store'])->name('commission-sessions.oral.store');
        Route::put('/competitions/{competition}/commission-sessions/second/orals/{application}', [ApplicationOralPresentationController::class, 'update'])->name('commission-sessions.oral.update');
        Route::post('/competitions/{competition}/commission-sessions/second/orals/{application}/complete', [ApplicationOralPresentationController::class, 'complete'])->name('commission-sessions.oral.complete');
    });

    // Ruta za pregled ocjenjivanja - dostupna i podnosiocu prijave kada je prijava odbijena
    Route::get('/evaluation/applications/{application}', [EvaluationController::class, 'create'])->name('evaluation.create');

    // Stara ruta za evaluatore (ako postoji)
    Route::middleware('role:evaluator')->group(function () {
        Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index'); // Prikaz svih prijava za bodovanje
        Route::post('/evaluations/{application}/score', [EvaluationController::class, 'score'])->name('evaluations.score'); // Unos bodova
        Route::post('/evaluations/{application}/comment', [EvaluationController::class, 'comment'])->name('evaluations.comment'); // Unos komentara
    });

    // Ugovori (ContractController)
    Route::get('/contracts/{application}/generate', [ContractController::class, 'generate'])->name('contracts.generate'); // Generisanje ugovora
    Route::post('/contracts/{application}', [ContractController::class, 'store'])->name('contracts.store'); // Kreiranje ugovora
    Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show'); // Prikaz ugovora
    Route::get('/contracts/{contract}/download', [ContractController::class, 'download'])->name('contracts.download'); // Download ugovora
    Route::post('/contracts/{contract}/upload', [ContractController::class, 'upload'])->name('contracts.upload'); // Upload potpisanog ugovora
    Route::middleware('role:admin')->post('/contracts/{contract}/approve', [ContractController::class, 'approve'])->name('contracts.approve'); // Potvrda ugovora (admin)

    // Izvještaji o realizaciji (ReportController)
    Route::get('/applications/{application}/report', [ReportController::class, 'create'])->name('reports.create'); // Prikaz forme za izvještaj o realizaciji
    Route::post('/applications/{application}/report', [ReportController::class, 'store'])->name('reports.store'); // Snimi izvještaj o realizaciji
    Route::get('/applications/{application}/report/financial', [ReportController::class, 'createFinancial'])->name('reports.create-financial'); // Prikaz forme za finansijski izvještaj
    Route::post('/applications/{application}/report/financial', [ReportController::class, 'storeFinancial'])->name('reports.store-financial'); // Snimi finansijski izvještaj
    Route::post('/reports/{report}/upload', [ReportController::class, 'upload'])->name('reports.upload'); // Upload dokaza realizacije
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download'); // Download izvještaja
    Route::middleware('role:admin')->post('/reports/{report}/evaluate', [ReportController::class, 'evaluate'])->name('reports.evaluate'); // Ocjena izvještaja

    // Obavještenja (NotificationController)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index'); // Prikaz obavještenja korisniku
    Route::post('/notifications/send', [NotificationController::class, 'send'])->name('notifications.send'); // Slanje obavještenja

    // Admin rute (dostupne superadmin, admin i konkurs_admin ulogama)
    Route::middleware('role:admin,konkurs_admin')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        });
    });

    // Admin rute za pregled prijave (dostupne admin, konkurs_admin i komisija ulogama)
    Route::middleware('role:admin,konkurs_admin,komisija')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            // Dozvoli pregled pojedinačne prijave i administratoru konkursa i članovima komisije
            Route::get('/applications/{application}', [AdminController::class, 'showApplication'])->name('applications.show');
        });
    });

    // Admin rute (dostupne samo superadmin i admin ulogama)
    Route::middleware('role:admin')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            // Upravljanje korisnicima (samo admin i superadmin)
            Route::get('/users', [AdminController::class, 'users'])->name('users.index');
            Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
            Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
            Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
            Route::post('/users/{user}/activate', [AdminController::class, 'activateUser'])->name('users.activate');
            Route::post('/users/{user}/deactivate', [AdminController::class, 'deactivateUser'])->name('users.deactivate');

            // Pregled prijava (samo admin i superadmin)
            Route::get('/applications', [AdminController::class, 'applications'])->name('applications.index');

            Route::get('/evidencija-aktivnosti', [CulturalActivityAdminController::class, 'index'])->name('cultural-activity.index');

            Route::prefix('e-placanje')->name('e-payments.')->group(function () {
                Route::get('/transakcije', [\App\Http\Controllers\Admin\PaymentTransactionController::class, 'index'])->name('transactions.index');
                Route::get('/transakcije/{payment_transaction}', [\App\Http\Controllers\Admin\PaymentTransactionController::class, 'show'])->name('transactions.show');
                Route::post('/transakcije/{payment_transaction}/provjeri-status', [\App\Http\Controllers\Admin\PaymentTransactionController::class, 'checkStatus'])
                    ->middleware('throttle:ep-admin-inquiry')
                    ->name('transactions.check-status');

                Route::get('/payment-types', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'index'])->name('payment-types.index');
                Route::get('/payment-types/create', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'create'])->name('payment-types.create');
                Route::post('/payment-types', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'store'])->name('payment-types.store');
                Route::get('/payment-types/{payment_type}/edit', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'edit'])->name('payment-types.edit');
                Route::put('/payment-types/{payment_type}', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'update'])->name('payment-types.update');
                Route::post('/payment-types/{payment_type}/activate', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'activate'])->name('payment-types.activate');
                Route::post('/payment-types/{payment_type}/deactivate', [\App\Http\Controllers\Admin\PaymentTypeController::class, 'deactivate'])->name('payment-types.deactivate');

                Route::get('/payment-types/{payment_type}/accounts', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'index'])->name('payment-types.accounts.index');
                Route::get('/payment-types/{payment_type}/accounts/create', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'create'])->name('payment-types.accounts.create');
                Route::post('/payment-types/{payment_type}/accounts', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'store'])->name('payment-types.accounts.store');
                Route::get('/payment-types/{payment_type}/accounts/{payment_account}/edit', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'edit'])->name('payment-types.accounts.edit');
                Route::put('/payment-types/{payment_type}/accounts/{payment_account}', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'update'])->name('payment-types.accounts.update');
                Route::post('/payment-types/{payment_type}/accounts/{payment_account}/activate', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'activate'])->name('payment-types.accounts.activate');
                Route::post('/payment-types/{payment_type}/accounts/{payment_account}/deactivate', [\App\Http\Controllers\Admin\PaymentAccountController::class, 'deactivate'])->name('payment-types.accounts.deactivate');

                Route::get('/payment-types/{payment_type}/availabilities', [\App\Http\Controllers\Admin\PaymentTypeAvailabilityController::class, 'index'])->name('payment-types.availabilities.index');
                Route::get('/payment-types/{payment_type}/availabilities/create', [\App\Http\Controllers\Admin\PaymentTypeAvailabilityController::class, 'create'])->name('payment-types.availabilities.create');
                Route::post('/payment-types/{payment_type}/availabilities', [\App\Http\Controllers\Admin\PaymentTypeAvailabilityController::class, 'store'])->name('payment-types.availabilities.store');
                Route::post('/payment-types/{payment_type}/availabilities/{payment_type_availability}/activate', [\App\Http\Controllers\Admin\PaymentTypeAvailabilityController::class, 'activate'])->name('payment-types.availabilities.activate');
                Route::post('/payment-types/{payment_type}/availabilities/{payment_type_availability}/deactivate', [\App\Http\Controllers\Admin\PaymentTypeAvailabilityController::class, 'deactivate'])->name('payment-types.availabilities.deactivate');

                Route::get('/payment-types/{payment_type}/accounts/{payment_account}/availabilities', [\App\Http\Controllers\Admin\PaymentAccountAvailabilityController::class, 'index'])->name('payment-types.accounts.availabilities.index');
                Route::get('/payment-types/{payment_type}/accounts/{payment_account}/availabilities/create', [\App\Http\Controllers\Admin\PaymentAccountAvailabilityController::class, 'create'])->name('payment-types.accounts.availabilities.create');
                Route::post('/payment-types/{payment_type}/accounts/{payment_account}/availabilities', [\App\Http\Controllers\Admin\PaymentAccountAvailabilityController::class, 'store'])->name('payment-types.accounts.availabilities.store');
                Route::post('/payment-types/{payment_type}/accounts/{payment_account}/availabilities/{payment_account_availability}/activate', [\App\Http\Controllers\Admin\PaymentAccountAvailabilityController::class, 'activate'])->name('payment-types.accounts.availabilities.activate');
                Route::post('/payment-types/{payment_type}/accounts/{payment_account}/availabilities/{payment_account_availability}/deactivate', [\App\Http\Controllers\Admin\PaymentAccountAvailabilityController::class, 'deactivate'])->name('payment-types.accounts.availabilities.deactivate');

                Route::get('/settings', [\App\Http\Controllers\Admin\EpModuleSettingsController::class, 'edit'])->name('settings.edit');
                Route::post('/settings', [\App\Http\Controllers\Admin\EpModuleSettingsController::class, 'update'])->name('settings.update');
            });
        });
    });

    // Odvojeno od redovnog brisanja: samo super administrator, jedan zatvoreni PM ili ŽP konkurs.
    Route::middleware('role:superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/competitions/archive-removal', [ArchivedTestCompetitionRemovalController::class, 'show'])
            ->name('archive-test-competition.show');
        Route::post('/competitions/archive-removal/preview', [ArchivedTestCompetitionRemovalController::class, 'preview'])
            ->name('archive-test-competition.preview');
        Route::post('/competitions/archive-removal', [ArchivedTestCompetitionRemovalController::class, 'destroy'])
            ->name('archive-test-competition.destroy');
        Route::get('/competitions/archive-test-mark', [ArchivedTestCompetitionMarkingController::class, 'show'])
            ->name('archive-test-mark.show');
        Route::post('/competitions/archive-test-mark/preview', [ArchivedTestCompetitionMarkingController::class, 'preview'])
            ->name('archive-test-mark.preview');
        Route::post('/competitions/archive-test-mark', [ArchivedTestCompetitionMarkingController::class, 'store'])
            ->name('archive-test-mark.store');
    });

    // Rute za upravljanje konkursima (samo za admin i konkurs_admin - kreiranje, editovanje, brisanje)
    // OVE RUTE MORAJU BITI PRVO zbog redosleda match-ovanja (specifičnije rute pre opštijih)
    Route::middleware('role:admin,konkurs_admin')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/competitions/create', [AdminController::class, 'createCompetition'])->name('competitions.create');
            Route::post('/competitions', [AdminController::class, 'storeCompetition'])->name('competitions.store');
            Route::get('/competitions/{competition}/edit', [AdminController::class, 'editCompetition'])->name('competitions.edit');
            Route::put('/competitions/{competition}', [AdminController::class, 'updateCompetition'])->name('competitions.update');
            Route::post('/competitions/{competition}/publish', [AdminController::class, 'publishCompetition'])->name('competitions.publish');
            Route::post('/competitions/{competition}/mmsp-test-preview/remove', [\App\Http\Controllers\Admin\MmspTestPreviewRemovalController::class, 'destroy'])
                ->name('competitions.mmsp-test-preview.remove');
            Route::get('/competitions/{competition}/second-call/create', [AdminController::class, 'createSecondCall'])->name('competitions.second-call.create');
            Route::post('/competitions/{competition}/second-call', [AdminController::class, 'storeSecondCall'])->name('competitions.second-call.store');
            Route::get('/notices/create', [StandaloneNoticeController::class, 'create'])->name('notices.create');
            Route::post('/notices', [StandaloneNoticeController::class, 'store'])->name('notices.store');
            Route::post('/competitions/{competition}/official-decision', [CompetitionOfficialDecisionController::class, 'store'])
                ->name('competitions.official-decision.store');
            Route::post('/competitions/{competition}/official-decision/{copy}/publish', [CompetitionOfficialDecisionController::class, 'publish'])
                ->name('competitions.official-decision.publish');
            Route::post('/competitions/{competition}/official-decision/{copy}/correct', [CompetitionOfficialDecisionController::class, 'correct'])
                ->name('competitions.official-decision.correct');
            Route::post('/competitions/{competition}/official-decision/{copy}/metadata', [CompetitionOfficialDecisionController::class, 'updateMetadata'])
                ->name('competitions.official-decision.update-metadata');
            Route::post('/competitions/{competition}/official-decision/{copy}/unpublish', [CompetitionOfficialDecisionController::class, 'unpublish'])
                ->name('competitions.official-decision.unpublish');
            Route::post('/competitions/{competition}/official-decision/{copy}/republish', [CompetitionOfficialDecisionController::class, 'republish'])
                ->name('competitions.official-decision.republish');
            Route::post('/competitions/{competition}/official-decision/{copy}/permanent-delete', [CompetitionOfficialDecisionController::class, 'permanentlyDelete'])
                ->name('competitions.official-decision.permanent-delete');
            // Kanonski MMSP — formalna Odluka, potpisani primjerak, jednokratna objava (KN-SYNC-009)
            Route::get('/competitions/{competition}/canonical-decision', [CanonicalAdministrativeController::class, 'secretariat'])->name('competitions.canonical-decision.show');
            Route::post('/competitions/{competition}/canonical-decision', [CanonicalAdministrativeController::class, 'recordDecision'])->name('competitions.canonical-decision.record');
            Route::post('/competitions/{competition}/canonical-decision/signed-copy', [CanonicalAdministrativeController::class, 'attachSignedCopy'])->name('competitions.canonical-decision.signed-copy');
            Route::post('/competitions/{competition}/canonical-decision/publish', [CanonicalAdministrativeController::class, 'publish'])->name('competitions.canonical-decision.publish');
            Route::delete('/competitions/{competition}', [AdminController::class, 'destroyCompetition'])->name('competitions.destroy');
        });
    });

    // Rute za upravljanje konkursima (dostupne superadmin, admin, konkurs_admin i komisija ulogama)
    Route::middleware('role:admin,konkurs_admin,komisija')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            // Upravljanje konkursima
            Route::get('/competitions', [AdminController::class, 'competitions'])->name('competitions.index');
            Route::get('/competitions/{competition}', [AdminController::class, 'showCompetition'])->name('competitions.show');

            // Zatvaranje konkursa (dostupno i predsjedniku komisije)
            Route::post('/competitions/{competition}/close', [AdminController::class, 'closeCompetition'])->name('competitions.close');
            Route::post('/competitions/{competition}/test-application-phase/close', [CanonicalTestApplicationPhaseController::class, 'close'])
                ->name('competitions.test-application-phase.close');

            // Rang lista
            Route::get('/competitions/{competition}/ranking', [AdminController::class, 'rankingList'])->name('competitions.ranking');
            Route::get('/competitions/{competition}/youth-ranking-archive', [\App\Http\Controllers\Admin\ArchivedCompetitionRankingController::class, 'youth'])->name('competitions.youth-ranking-archive');
            Route::get('/competitions/{competition}/mmsp-ranking-archive', [\App\Http\Controllers\Admin\ArchivedCompetitionRankingController::class, 'mmsp'])->name('competitions.mmsp-ranking-archive');
            Route::get('/competitions/{competition}/mmsp-decision-archive', [\App\Http\Controllers\Admin\ArchivedMmspDecisionController::class, 'show'])->name('competitions.mmsp-decision-archive');
            Route::get('/competitions/{competition}/mmsp-decision-archive/download', [\App\Http\Controllers\Admin\ArchivedMmspDecisionController::class, 'download'])->name('competitions.mmsp-decision-archive.download');
            Route::post('/competitions/{competition}/winners', [AdminController::class, 'selectWinners'])->name('competitions.select-winners');
            Route::get('/competitions/{competition}/decision', [AdminController::class, 'generateDecision'])->name('competitions.decision');
        });
    });

    // Rute za upravljanje komisijom za konkurse (dostupno i konkurs_admin roli)
    Route::middleware('role:admin,konkurs_admin')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/commissions', [AdminController::class, 'commissions'])->name('commissions.index');
            Route::get('/commissions/create', [AdminController::class, 'createCommission'])->name('commissions.create');
            Route::post('/commissions', [AdminController::class, 'storeCommission'])->name('commissions.store');
            Route::get('/commissions/{commission}', [AdminController::class, 'showCommission'])->name('commissions.show');
            Route::get('/commissions/{commission}/edit', [AdminController::class, 'editCommission'])->name('commissions.edit');
            Route::put('/commissions/{commission}', [AdminController::class, 'updateCommission'])->name('commissions.update');
            Route::delete('/commissions/{commission}', [AdminController::class, 'destroyCommission'])->name('commissions.destroy');
            Route::post('/commissions/{commission}/members', [AdminController::class, 'addCommissionMember'])->name('commissions.members.add');
            Route::get('/commissions/members/{member}/sign', [AdminController::class, 'signDeclarations'])->name('commissions.members.sign');
            Route::post('/commissions/members/{member}/sign', [AdminController::class, 'storeDeclarations'])->name('commissions.members.store-declarations');
            Route::post('/commissions/members/{member}/status', [AdminController::class, 'updateMemberStatus'])->name('commissions.members.update-status');
            Route::post('/commissions/members/{member}/details', [AdminController::class, 'updateCanonicalMemberDetails'])->name('commissions.members.update-details');
            Route::delete('/commissions/members/{member}', [AdminController::class, 'deleteMember'])->name('commissions.members.delete');

            // Kanonska MMSP Komisija — evidencija imenovanja, izjava, upražnjenosti i zamjena (KN-SYNC-012)
            Route::get('/competitions/{competition}/canonical-commission', [CanonicalCommissionController::class, 'show'])->name('competitions.canonical-commission.show');
            Route::post('/competitions/{competition}/canonical-commission', [CanonicalCommissionController::class, 'establish'])->name('competitions.canonical-commission.establish');
            Route::post('/competitions/{competition}/canonical-commission/members', [CanonicalCommissionController::class, 'appoint'])->name('competitions.canonical-commission.appoint');
            Route::post('/competitions/{competition}/canonical-commission/members/{member}/declarations', [CanonicalCommissionController::class, 'recordDeclarations'])->name('competitions.canonical-commission.declarations');
            Route::post('/competitions/{competition}/canonical-commission/members/{member}/vacate', [CanonicalCommissionController::class, 'vacate'])->name('competitions.canonical-commission.vacate');
            Route::post('/competitions/{competition}/canonical-commission/members/{member}/replace', [CanonicalCommissionController::class, 'replace'])->name('competitions.canonical-commission.replace');
            Route::post('/competitions/{competition}/canonical-commission/conflicts', [CanonicalCommissionController::class, 'refreshConflicts'])->name('competitions.canonical-commission.conflicts');
            Route::get('/competitions/{competition}/canonical-sessions', [CanonicalSessionController::class, 'adminShow'])->name('competitions.canonical-sessions.show');
            Route::get('/competitions/{competition}/canonical-review', [ApplicationProcessController::class, 'adminIndex'])->name('competitions.canonical-review.index');
            Route::get('/competitions/{competition}/canonical-review/{application}', [ApplicationProcessController::class, 'adminShow'])->name('competitions.canonical-review.show');
        });
    });
});

// Ako želiš javno dostupne rute za prikaz konkursa/tendera (bez prijave), možeš ih dodati ovdje:
// Route::get('/competitions', [CompetitionsController::class, 'publicIndex'])->name('competitions.public'); // Javni prikaz konkursa
// Route::get('/tenders', [TendersController::class, 'publicIndex'])->name('tenders.public'); // Javni prikaz tendera

// Sve rute su detaljno iskomentarisane radi lakšeg održavanja i daljeg razvoja.
// Svaka ruta ima objašnjenje i jasno je kojoj funkcionalnosti pripada.
// Ako budeš dodavao još modula, nastavi sa ovim principom grupisanja i komentarisanja!
