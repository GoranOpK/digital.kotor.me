<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Application;
use App\Identity\Runtime\CurrentIdentityResolver;
use App\Support\CompetitionProgramCatalog;
use App\Support\CanonicalDocumentCatalog;
use App\Support\CanonicalLegalForm;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\KnApplicationClassification;
use App\Support\KnOmladinskoDocumentPackage;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Carbon\Carbon;

class CompetitionsController extends Controller
{
    /**
     * Prikaz programskog huba ili filtrirane liste javno dostupnih konkursa.
     * Tip je dodatni uslov postojećeg javnog upita. Nepoznat tip i MMSP bez
     * testne dozvole vraćaju hub. Ovlašćeni MMSP test ostaje development lista nacrta.
     */
    public function index(Request $request): View
    {
        $requestedType = $request->query('type');
        $requestedType = is_string($requestedType) ? $requestedType : null;

        if ($requestedType === CompetitionProfileResolver::TYPE_CANONICAL
            && ! $this->isPublicCompetitionListType($requestedType)
            && $this->viewerMayListMmspTestPreviews()) {
            return view('competitions.index', [
                'showHub' => false,
                'programs' => [],
                'competitions' => $this->canonicalTestPreviewCompetitions(),
                'showZenskoGuidePdf' => false,
                'showOmladinskoGuidePdf' => false,
                'showMmspGuidePdf' => true,
                'selectedProgramTitle' => CompetitionProgramCatalog::definitions()[$requestedType]['title'] ?? null,
            ]);
        }

        if (! $this->isPublicCompetitionListType($requestedType)) {
            return view('competitions.index', [
                'showHub' => true,
                'programs' => $this->programsWithPublicStats(),
                'competitions' => collect(),
                'showZenskoGuidePdf' => false,
                'showOmladinskoGuidePdf' => false,
                'showMmspGuidePdf' => false,
                'selectedProgramTitle' => null,
            ]);
        }

        $competitions = $this->publicCompetitions($requestedType);
        $showZenskoGuidePdf = $requestedType === 'zensko';
        $selectedProgramTitle = CompetitionProgramCatalog::definitions()[$requestedType]['title'] ?? null;

        return view('competitions.index', [
            'showHub' => false,
            'programs' => [],
            'competitions' => $competitions,
            'showZenskoGuidePdf' => $showZenskoGuidePdf,
            'showOmladinskoGuidePdf' => $requestedType === 'omladinsko',
            'showMmspGuidePdf' => $requestedType === CompetitionProfileResolver::TYPE_CANONICAL,
            'selectedProgramTitle' => $selectedProgramTitle,
        ]);
    }

    private function isPublicCompetitionListType(?string $type): bool
    {
        return is_string($type)
            && in_array($type, CompetitionProgramCatalog::publiclyAvailableTypes(), true);
    }

    /**
     * Javni brojevi po programu. Program u razvoju ostaje na nuli, bez upita,
     * osim ovlašćenog MMSP testnog pregleda.
     *
     * @return array<string, array<string, mixed>>
     */
    private function programsWithPublicStats(): array
    {
        $programs = [];
        $mayListMmspTests = $this->viewerMayListMmspTestPreviews();

        foreach (CompetitionProgramCatalog::definitions() as $type => $definition) {
            $programType = is_string($definition['type'] ?? null) ? $definition['type'] : null;
            $isPublic = ($definition['status'] ?? '') === CompetitionProgramCatalog::STATUS_ACTIVE
                && CompetitionProgramCatalog::isPubliclyAvailable($programType);

            if ($isPublic && is_string($programType)) {
                $competitions = $this->publicCompetitions($programType);
                $definition['active_competitions'] = $competitions
                    ->filter(fn (Competition $competition) => (bool) $competition->is_open)
                    ->count();
                $definition['total_competitions'] = $competitions->count();
            } else {
                $definition['active_competitions'] = 0;
                $definition['total_competitions'] = 0;
            }

            $definition['test_preview_list'] = false;
            if (! $isPublic
                && $programType === CompetitionProfileResolver::TYPE_CANONICAL
                && $mayListMmspTests) {
                $previews = $this->canonicalTestPreviewCompetitions();
                $definition['active_competitions'] = $previews
                    ->filter(fn (Competition $competition) => (bool) $competition->is_open)
                    ->count();
                $definition['total_competitions'] = $previews->count();
                $definition['test_preview_list'] = true;
                $definition['public_badge'] = 'Aktivan modul';
                $definition['description'] = 'Zvanični MMSP modul. Testni nacrti su posebno označeni, a prijava na njih nije zvanični zahtjev za subvenciju.';
            }

            $programs[$type] = $definition;
        }

        return $programs;
    }

    /**
     * Svaki prijavljeni korisnik koji može da otvori početnu stranicu konkursa
     * vidi MMSP testne nacrte. Komisija i kulturne uloge ostaju na middleware pravilu.
     */
    private function viewerMayListMmspTestPreviews(): bool
    {
        return auth()->check();
    }

    /**
     * Samo kanonski MMSP nacrti sa testnim pregledom. Datumski uslov je isti
     * kao na javnoj listi: početak je nastupio, nije upisan, ili je testna
     * prijavna faza već zatvorena.
     */
    private function canonicalTestPreviewCompetitions()
    {
        $now = now();

        return Competition::query()
            ->where('type', CompetitionProfileResolver::TYPE_CANONICAL)
            ->where('status', 'draft')
            ->where('is_test_preview', true)
            ->where(function ($query) use ($now) {
                $query->where('start_date', '<=', $now->toDateString())
                    ->orWhereNull('start_date')
                    ->orWhereNotNull('canonical_test_applications_closed_at');
            })
            ->orderBy('start_date', 'asc')
            ->get()
            ->map(function ($competition) {
                $competition->is_open = $competition->is_open;

                if ($competition->is_open) {
                    $diff = now()->diff($competition->deadline);
                    $competition->days_remaining = $diff->days;
                    $competition->hours_remaining = $diff->h;
                    $competition->minutes_remaining = $diff->i;
                } else {
                    $competition->days_remaining = 0;
                    $competition->hours_remaining = 0;
                    $competition->minutes_remaining = 0;
                }

                return $competition;
            });
    }

    /**
     * Postojeći javni upit, sužen na jedan javno dostupan tip.
     */
    private function publicCompetitions(string $type)
    {
        $now = now();

        return Competition::query()
            ->where(function ($query) {
                $query->where(function ($published) {
                    $published->where('status', 'published')
                        ->whereIn('type', CompetitionProgramCatalog::publiclyAvailableTypes());
                })->orWhere(function ($preview) {
                    $preview->where('status', 'draft')
                        ->where('type', CompetitionProfileResolver::TYPE_CANONICAL)
                        ->where('is_test_preview', true);
                });
            })
            ->where(function ($query) use ($now) {
                // Konkurs je vidljiv korisnicima samo ako je datum početka danas ili u prošlosti.
                // Izuzetak je zatvorena kanonska testna prijavna faza: ostaje na listi i kad
                // je početak u budućnosti, sa statusom zatvorenih prijava.
                $query->where('start_date', '<=', $now->toDateString())
                      ->orWhereNull('start_date')
                      ->orWhere(function ($closedPreview) {
                          $closedPreview->where('status', 'draft')
                              ->where('type', CompetitionProfileResolver::TYPE_CANONICAL)
                              ->where('is_test_preview', true)
                              ->whereNotNull('canonical_test_applications_closed_at');
                      });
            })
            ->where('type', $type)
            ->orderBy('start_date', 'asc')
            ->get()
            ->map(function ($competition) {
                $competition->is_open = $competition->is_open;

                if ($competition->is_open) {
                    $diff = now()->diff($competition->deadline);
                    $competition->days_remaining = $diff->days;
                    $competition->hours_remaining = $diff->h;
                    $competition->minutes_remaining = $diff->i;
                } else {
                    $competition->days_remaining = 0;
                    $competition->hours_remaining = 0;
                    $competition->minutes_remaining = 0;
                }

                return $competition;
            });
    }

    /**
     * Prikaz detalja konkursa
     */
    public function show(Competition $competition): View
    {
        $now = now();
        
        // Redovno objavljen aktivan profil ili eksplicitni kanonski MMSP testni preview.
        // Zatvorena testna prijavna faza ostaje vidljiva i kad je početak u budućnosti.
        $startsLater = $competition->start_date && $competition->start_date->startOfDay() > $now;
        if (! $competition->isPubliclyAccessibleForApplications()
            || ($startsLater && ! $competition->isCanonicalTestApplicationPhaseClosed())) {
            abort(404, 'Konkurs nije pronađen ili još uvijek nije počeo.');
        }

        $isOpen = $competition->is_open;
        $isUpcoming = $competition->is_upcoming;
        $deadline = $competition->deadline;
        
        $daysRemaining = 0;
        $hoursRemaining = 0;
        $minutesRemaining = 0;

        if ($isOpen) {
            $diff = now()->diff($deadline);
            $daysRemaining = $diff->days;
            $hoursRemaining = $diff->h;
            $minutesRemaining = $diff->i;
        }

        // Proveri da li korisnik već ima prijavu na ovaj konkurs
        $userApplication = null;
        $userType = null;
        $applicantType = null;
        $knIsRegisteredBusiness = false;
        $knCanChoosePlannedForm = false;
        $knFormApplicantType = null;
        $knAllowsRazvoj = false;
        $knSupportsOmladinskoDraft = false;
        $canonicalLegalForm = null;
        $canonicalApplicantTypeLabel = null;
        if (auth()->check()) {
            $user = auth()->user();
            $identity = app(CurrentIdentityResolver::class)->viewFor($user);
            $userType = $identity->userType;
            if ($competition->type === \App\Services\Competitions\Profile\CompetitionProfileResolver::TYPE_CANONICAL) {
                $userApplication = app(\App\Services\Competitions\CanonicalBeneficiaryApplications::class)
                    ->userApplicationForCompetition($competition, (int) auth()->id());
            } else {
                $userApplication = $competition->applications()
                    ->where('user_id', auth()->id())
                    ->first();
            }

            $applicantType = app(CurrentIdentityResolver::class)->applicantTypeFor($user);
            $kn = KnApplicationClassification::fromUserType($userType, $competition->type);
            $knIsRegisteredBusiness = $kn->isRegisteredBusiness;
            $knCanChoosePlannedForm = $kn->canChoosePlannedForm && $identity->hasCurrentSubjectIdentity();
            $knAllowsRazvoj = $kn->allowsStage(KnApplicationClassification::STAGE_RAZVOJ);
            $knSupportsOmladinskoDraft = $kn->supportsOmladinskoDraft();
            $knFormApplicantType = $identity->hasCurrentSubjectIdentity() && $kn->allowedApplicantTypes !== []
                ? $kn->defaultFormApplicantType()
                : null;

            if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
                $storedCanonicalForm = $userApplication?->canonicalApplicantForm?->legal_form;
                $identityForm = CanonicalLegalForm::forUserType(is_string($userType) ? $userType : null);
                $canonicalLegalForm = CanonicalLegalForm::isValid($storedCanonicalForm)
                    ? $storedCanonicalForm
                    : $identityForm;

                if ($canonicalLegalForm === CanonicalLegalForm::PREDUZETNIK) {
                    $canonicalApplicantTypeLabel = 'Preduzetnik — Obrazac P1a';
                } elseif ($canonicalLegalForm === CanonicalLegalForm::DRUSTVO) {
                    $canonicalApplicantTypeLabel = 'Privredno društvo (DOO) — Obrazac P1b';
                } elseif ($canonicalLegalForm === CanonicalLegalForm::USTANOVA) {
                    $canonicalApplicantTypeLabel = \App\Support\PrivateInstitutionDisplay::MMSP_FORM_HEADING;
                }
            }
        }

        // Dokument labels za mapiranje
        $documentLabels = [
            'potvrda_zavod_nezaposleni' => Application::getZavodNezaposleniDocumentLabel(),
            'licna_karta' => 'Ovjerena kopija lične karte',
            'crps_resenje' => 'Rješenje o upisu u CRPS',
            'pib_resenje' => 'Rješenje o registraciji PJ Poreske uprave',
            'pdv_resenje' => 'Rješenje o registraciji za PDV',
            'statut' => 'Važeći Statut društva',
            'karton_potpisa' => 'Važeći karton deponovanih potpisa',
            'potvrda_neosudjivanost' => 'Potvrda da se ne vodi krivični postupak na ime podnositeljke prijave odnosno preduzetnice izdatu od Osnovnog suda',
            'uvjerenje_opstina_porezi' => 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime podnositeljke prijave odnosno preduzetnice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada',
            'uvjerenje_opstina_nepokretnost' => 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave odnosno preduzetnice',
            'potvrda_upc_porezi' => 'Potvrda Uprave prihoda i carina o urednom izmirivanju poreza i doprinosa ne stariju od 30 dana, na ime preduzetnice',
            'ioppd_obrazac' => 'Odgovarajući obrazac za posljednji mjesec uplate poreza i doprinosa za zaposlene ovjeren od Uprave prihoda i carina, kao dokaz o broju zaposlenih (IOPPD Obrazac)',
            'godisnji_racuni' => 'Komplet obrazaca za godišnje račune (Bilans stanja, Bilans uspjeha, Analitika kupaca i dobavljača) za prethodnu godinu',
            'izvjestaj_realizacija' => 'Izvještaj o realizaciji prethodne podrške',
            'finansijski_izvjestaj' => 'Finansijski izvještaj',
            'dokaz_ziro_racun' => 'Dokaz o broju poslovnog žiro računa preduzetnice',
            'predracuni_nabavka' => 'Predračuni za planiranu nabavku',
            'izvjestaj_registar_kase' => 'Izvještaj sa registra kase',
        ];

        // Generiši početnu listu dokumenata prema V1 obliku Obrasca 1 i registrovanosti biznisa
            $previewApplicantType = $knFormApplicantType ?? $applicantType;
        $defaultDocuments = [];
        $omladinskoPackage = null;
        if ($competition->type === 'omladinsko') {
            $omladinskoPackage = KnOmladinskoDocumentPackage::resolve(
                $previewApplicantType,
                KnApplicationClassification::STAGE_ZAPOCINJANJE,
                $knIsRegisteredBusiness,
                \App\Support\UserType::isPrivateInstitution(is_string($userType) ? $userType : null)
                    ? \App\Support\UserType::PRIVATE_INSTITUTION
                    : null,
            );
            $defaultDocuments = $omladinskoPackage->displayedDocumentTypes();
        } elseif ($previewApplicantType === 'preduzetnica' || $previewApplicantType === 'fizicko_lice' || $previewApplicantType === 'doo' || $previewApplicantType === 'ostalo') {
            $defaultDocuments = Application::getRequiredDocumentsForType(
                $previewApplicantType,
                'započinjanje',
                $knIsRegisteredBusiness
            );
        }

        // Mapiraj dokumente u ljudski čitljive nazive
        $requiredDocuments = array_map(function($docType) use ($documentLabels, $applicantType, $previewApplicantType, $knIsRegisteredBusiness, $omladinskoPackage) {
            if ($omladinskoPackage !== null) {
                return $omladinskoPackage->labels()[$docType] ?? $docType;
            }

            $label = $documentLabels[$docType] ?? $docType;
            $labelType = $previewApplicantType ?: $applicantType;
            
            // Za preduzetnice i fizičko lice, dodaj napomene za opcione dokumente i ažuriraj tekstove
            if ($labelType === 'preduzetnica' || $labelType === 'fizicko_lice') {
                if ($docType === 'crps_resenje') {
                    $label = 'Rješenje o upisu u CRPS (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'pib_resenje') {
                    $label = 'Rješenje o registraciji PJ Poreske uprave (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'pdv_resenje') {
                    $label = 'Rješenje o registraciji za PDV (ukoliko ima registrovanu djelatnost i ako je obveznik PDV-a) ili potvrdu da nije PDV obveznik (ukoliko nije PDV obveznik)';
                } elseif ($docType === 'potvrda_neosudjivanost') {
                    $label = 'Potvrda da se ne vodi krivični postupak na ime podnositeljke prijave odnosno preduzetnice izdatu od Osnovnog suda';
                } elseif ($docType === 'uvjerenje_opstina_porezi') {
                    $label = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime podnositeljke prijave odnosno preduzetnice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
                } elseif ($docType === 'uvjerenje_opstina_nepokretnost') {
                    $label = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave odnosno preduzetnice';
                } elseif ($docType === 'dokaz_ziro_racun') {
                    $label = 'Dokaz o broju poslovnog žiro računa preduzetnice (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'predracuni_nabavka') {
                    $label = 'Predračuni za planiranu nabavku';
                } elseif ($docType === 'potvrda_upc_porezi') {
                    $label = 'Potvrda Uprave prihoda i carina o urednom izmirivanju poreza i doprinosa ne stariju od 30 dana, na ime preduzetnice';
                } elseif ($docType === 'ioppd_obrazac') {
                    $label = 'Odgovarajući obrazac za posljednji mjesec uplate poreza i doprinosa za zaposlene ovjeren od Uprave prihoda i carina, kao dokaz o broju zaposlenih (IOPPD Obrazac)';
                }
            }
            // Za DOO i Ostalo (započinjanje - početna lista) – tekstovi prema Odluci
            elseif ($labelType === 'doo' || $labelType === 'ostalo') {
                if ($docType === 'licna_karta') {
                    $label = 'Ovjerenu kopiju lične karte';
                } elseif ($docType === 'crps_resenje') {
                    $label = 'Rješenje o upisu u CRPS (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'pib_resenje') {
                    $label = 'Rješenje o registraciji PJ Poreske uprave (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'pdv_resenje') {
                    $label = 'Rješenje o registraciji za PDV (ukoliko ima registrovanu djelatnost i ako je obveznik PDV-a) ili potvrdu da nije PDV obveznik (ukoliko nije PDV obveznik)';
                } elseif ($docType === 'statut') {
                    $label = 'Važeći Statut društva (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'karton_potpisa') {
                    $label = 'Važeći karton deponovanih potpisa (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'potvrda_neosudjivanost') {
                    $label = 'Potvrda da se ne vodi krivični postupak na ime podnositeljke prijave odnosno osnivačice ili jedne od osnivačica i izvršne direktorice izdatu od strane Osnovnog suda';
                } elseif ($docType === 'uvjerenje_opstina_porezi') {
                    $label = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime podnositeljke prijave odnosno osnivačice ili jedne od osnivačica i izvršne direktorice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
                } elseif ($docType === 'uvjerenje_opstina_nepokretnost') {
                    $label = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave odnosno osnivačice ili jedne od osnivačica i izvršne direktorice';
                } elseif ($docType === 'dokaz_ziro_racun') {
                    $label = 'Dokaz o broju poslovnog žiro računa društva (ukoliko ima registrovanu djelatnost)';
                } elseif ($docType === 'predracuni_nabavka') {
                    $label = 'Predračune za planiranu nabavku';
                } elseif ($docType === 'godisnji_racuni') {
                    $label = 'Komplet obrazaca za godišnje račune (Bilans stanja, Bilans uspjeha, Analitika kupaca i dobavljača) za prethodnu godinu';
                } elseif ($docType === 'potvrda_upc_porezi') {
                    $label = 'Potvrda Uprave prihoda i carina o urednom izmirivanju poreza i doprinosa ne stariju od 30 dana, na ime osnivačice ili jedne od osnivačica i izvršne direktorice i na ime društva';
                } elseif ($docType === 'ioppd_obrazac') {
                    $label = 'Odgovarajući obrazac za posljednji mjesec uplate poreza i doprinosa za zaposlene ovjeren od Uprave prihoda i carina, kao dokaz o broju zaposlenih (IOPPD Obrazac)';
                }
            }
            
            $poLabels = \App\Models\Application::overlayContextualDocumentLabels(
                [],
                $previewApplicantType ?: $applicantType,
                'započinjanje',
                $knIsRegisteredBusiness
            );
            if (isset($poLabels[$docType])) {
                $label = $poLabels[$docType];
            }

            return $label;
        }, $defaultDocuments);

        // Dodaj obavezne dokumente koje svi moraju imati
        $previewType = $previewApplicantType ?: $applicantType;
        $isYouthCompetition = CompetitionProfileResolver::resolve($competition->type)->key()
            === CompetitionProfileResolver::TYPE_YOUTH;
        $requiredDocumentsNotice = null;
        if ($isYouthCompetition && ($omladinskoPackage === null || $omladinskoPackage->number === null)) {
            $requiredDocuments = [];
            $requiredDocumentsNotice = 'Obrasci za prijavu određuju se prema tipu podnosioca i fazi razvoja biznisa.';
        } elseif ($omladinskoPackage !== null && $omladinskoPackage->number !== null) {
            $formTitles = $omladinskoPackage->formTitles();
            array_unshift($requiredDocuments, $formTitles['m2']);
            array_unshift($requiredDocuments, $formTitles['m1']);
        } elseif (\App\Models\Application::usesStartingCommercialCompanyLabels($previewType, 'započinjanje')) {
            $formTitles = \App\Models\Application::startingCommercialCompanyFormTitles();
            array_unshift($requiredDocuments, $formTitles['obrazac_2']);
            array_unshift($requiredDocuments, $formTitles['obrazac_1b']);
        } elseif ($previewApplicantType === 'preduzetnica' || $previewApplicantType === 'preduzetnik' || $previewApplicantType === 'fizicko_lice' || $applicantType === 'preduzetnica' || $applicantType === 'preduzetnik' || $applicantType === 'fizicko_lice') {
            array_unshift($requiredDocuments, 'Popunjena forma za biznis plan (obrazac 2 — Forma za biznis plan)');
            array_unshift($requiredDocuments, $competition->type === 'omladinsko'
                ? 'Prijava na konkurs za podsticaj preduzetništva mladih (obrazac 1a)'
                : 'Obrazac 1a – preduzetnica');
        } elseif ($previewApplicantType === 'doo' || $previewApplicantType === 'ostalo' || $previewApplicantType === 'privredno_drustvo' || $applicantType === 'doo' || $applicantType === 'ostalo' || $applicantType === 'privredno_drustvo') {
            array_unshift($requiredDocuments, 'Popunjenu formu za biznis plan (obrazac 2)');
            array_unshift($requiredDocuments, $competition->type === 'omladinsko'
                ? 'Prijavu na konkurs za podsticaj preduzetništva mladih (obrazac 1b)'
                : (\App\Support\UserType::isPrivateInstitution(is_string($userType) ? $userType : null)
                    ? 'Obrazac 1b'
                    : 'Obrazac 1b – privredno društvo'));
        } else {
            array_unshift($requiredDocuments, 'Popunjena forma za biznis plan (Obrazac 2)');
            array_unshift($requiredDocuments, 'Prijava na konkurs (Obrazac 1a ili 1b)');
        }

        $omladinskoPreviewMaps = [];
        if ($competition->type === 'omladinsko') {
            $documentLabels = [];
            foreach ([
                ['fizicko_lice', KnApplicationClassification::STAGE_ZAPOCINJANJE],
                ['preduzetnik', KnApplicationClassification::STAGE_ZAPOCINJANJE],
                ['preduzetnik', KnApplicationClassification::STAGE_RAZVOJ],
                ['privredno_drustvo', KnApplicationClassification::STAGE_ZAPOCINJANJE],
                ['privredno_drustvo', KnApplicationClassification::STAGE_RAZVOJ],
            ] as [$type, $stage]) {
                $package = KnOmladinskoDocumentPackage::resolve(
                    $type,
                    $stage,
                    $knIsRegisteredBusiness,
                    $type === 'privredno_drustvo' && \App\Support\UserType::isPrivateInstitution(is_string($userType) ? $userType : null)
                        ? \App\Support\UserType::PRIVATE_INSTITUTION
                        : null,
                );
                $omladinskoPreviewMaps[$type][$stage] = [
                    'items' => $package->previewItems(),
                ];
                foreach ($package->labels() as $docType => $label) {
                    $documentLabels[$docType] = $label;
                }
            }
        }

        // Javni MMSP preview koristi isključivo kanonski katalog dokumentacije iz Odluke čl. 14.
        // Ne koristi legacy ženski/omladinski preview.
        $canonicalDocumentPreviewMaps = [];
        if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
            foreach (CanonicalLegalForm::codes() as $legalForm) {
                $catalog = CanonicalDocumentCatalog::forLegalForm($legalForm, (int) $competition->year);
                $canonicalDocumentPreviewMaps[$legalForm] = array_map(
                    static function (array $item): string {
                        $label = $item['label'];
                        if (! empty($item['condition'])) {
                            $label .= ' — '.$item['condition'];
                        }
                        if (! empty($item['supplement'])) {
                            $label .= ' Dodatno: '.$item['supplement']['label'].' — '.$item['supplement']['condition'];
                        }

                        return $label;
                    },
                    $catalog->items()
                );
            }
        }

        return view('competitions.show', compact(
            'competition',
            'deadline',
            'daysRemaining',
            'hoursRemaining',
            'minutesRemaining',
            'isOpen',
            'isUpcoming',
            'requiredDocuments',
            'requiredDocumentsNotice',
            'userApplication',
            'userType',
            'applicantType',
            'documentLabels',
            'knIsRegisteredBusiness',
            'knCanChoosePlannedForm',
            'knFormApplicantType',
            'knAllowsRazvoj',
            'knSupportsOmladinskoDraft',
            'omladinskoPreviewMaps',
            'canonicalDocumentPreviewMaps',
            'canonicalLegalForm',
            'canonicalApplicantTypeLabel'
        ));
    }
}
