<?php

namespace App\Models;

use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CanonicalDocumentCatalog;
use App\Support\KnApplicationClassification;
use App\Support\KnOmladinskoDocumentPackage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Security\JmbEncryptedReadException;
use App\Security\JmbEncryptedReadService;

class Application extends Model
{
    use HasFactory;
    use SynchronizesJmbEncryption;

    public const DOCUMENT_POTVRDA_ZAVOD_NEZAPOSLENI = 'potvrda_zavod_nezaposleni';

    /**
     * Dozvoljeni upload tipovi ženskog toka (postojeći enum).
     *
     * @var list<string>
     */
    public const ZENSKO_UPLOAD_DOCUMENT_TYPES = [
        'licna_karta',
        'crps_resenje',
        'pib_resenje',
        'pdv_resenje',
        'statut',
        'karton_potpisa',
        'potvrda_neosudjivanost',
        'uvjerenje_opstina_porezi',
        'uvjerenje_opstina_nepokretnost',
        'potvrda_upc_porezi',
        'ioppd_obrazac',
        'godisnji_racuni',
        'izvjestaj_realizacija',
        'finansijski_izvjestaj',
        'izvjestaj_registar_kase',
        'dokaz_ziro_racun',
        'predracuni_nabavka',
        'potvrda_zavod_nezaposleni',
        'ostalo',
    ];

    /**
     * PO-adopted labels for registered Preduzetnica / započinjanje.
     * Other flows keep existing conditional wording.
     *
     * @return array<string, string>
     */
    public static function registeredPreduzetnicaStartingBusinessDocumentLabels(): array
    {
        return [
            'crps_resenje' => 'Rješenje o upisu u Centralni registar privrednih subjekata (CRPS)',
            'pib_resenje' => 'Rješenje o registraciji kod PJ Poreske uprave',
            'pdv_resenje' => 'Rješenje o registraciji za PDV, ukoliko je PDV obveznik, odnosno potvrda da nije PDV obveznik',
            'dokaz_ziro_racun' => 'Dokaz o broju poslovnog žiro računa',
        ];
    }

    public static function usesRegisteredPreduzetnicaStartingBusinessLabels(
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): bool {
        return $applicantType === 'preduzetnica'
            && $businessStage === 'započinjanje'
            && (bool) $isRegistered;
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function overlayRegisteredPreduzetnicaStartingBusinessLabels(
        array $labels,
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): array {
        if (!self::usesRegisteredPreduzetnicaStartingBusinessLabels($applicantType, $businessStage, $isRegistered)) {
            return $labels;
        }

        return array_merge($labels, self::registeredPreduzetnicaStartingBusinessDocumentLabels());
    }

    /**
     * PO-adopted labels for registered Preduzetnica / razvoj.
     * Other flows keep existing wording. Internal keys stay unchanged.
     *
     * @return array<string, string>
     */
    public static function registeredPreduzetnicaDevelopingBusinessDocumentLabels(): array
    {
        return [
            'licna_karta' => 'Ovjerena kopija lične karte',
            'crps_resenje' => 'Rješenje o upisu u Centralni registar privrednih subjekata (CRPS)',
            'pib_resenje' => 'Rješenje o registraciji kod PJ Poreske uprave',
            'pdv_resenje' => 'Rješenje o registraciji za PDV, ukoliko je PDV obveznik, odnosno potvrda da nije PDV obveznik',
            'potvrda_neosudjivanost' => 'Potvrda Osnovnog suda da se protiv preduzetnice ne vodi krivični postupak',
            'uvjerenje_opstina_porezi' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju lokalnih obaveza na ime preduzetnice, ne starije od 30 dana',
            'uvjerenje_opstina_nepokretnost' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju poreza na nepokretnost na ime preduzetnice, ne starije od 30 dana',
            'potvrda_upc_porezi' => 'Potvrda Poreske uprave o urednom izmirivanju poreza i doprinosa na ime preduzetnice, ne starija od 30 dana',
            'ioppd_obrazac' => 'IOPPD obrazac za posljednji mjesec ili potvrda Poreske uprave da preduzetnica nema zaposlenih',
            'dokaz_ziro_racun' => 'Dokaz o broju poslovnog žiro računa',
            'potvrda_zavod_nezaposleni' => 'Potvrda Zavoda za zapošljavanje da se nalazi na evidenciji nezaposlenih lica duže od 12 mjeseci',
            'predracuni_nabavka' => 'Predračuni za planiranu nabavku',
        ];
    }

    public static function usesRegisteredPreduzetnicaDevelopingBusinessLabels(
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): bool {
        return $applicantType === 'preduzetnica'
            && $businessStage === 'razvoj'
            && (bool) $isRegistered;
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function overlayRegisteredPreduzetnicaDevelopingBusinessLabels(
        array $labels,
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): array {
        if (!self::usesRegisteredPreduzetnicaDevelopingBusinessLabels($applicantType, $businessStage, $isRegistered)) {
            return $labels;
        }

        return array_merge($labels, self::registeredPreduzetnicaDevelopingBusinessDocumentLabels());
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function overlayRegisteredPreduzetnicaContextualLabels(
        array $labels,
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): array {
        return self::overlayRegisteredPreduzetnicaDevelopingBusinessLabels(
            self::overlayRegisteredPreduzetnicaStartingBusinessLabels(
                $labels,
                $applicantType,
                $businessStage,
                $isRegistered
            ),
            $applicantType,
            $businessStage,
            $isRegistered
        );
    }

    /**
     * PO-adopted labels for registered commercial company / započinjanje (DOO/AD/OD/KD).
     *
     * @return array<string, string>
     */
    public static function registeredStartingCommercialCompanyDocumentLabels(): array
    {
        return [
            'licna_karta' => 'Ovjerena kopija lične karte osnivačice ili jedne od osnivačica i izvršne direktorice',
            'crps_resenje' => 'Rješenje o upisu u Centralni registar privrednih subjekata (CRPS)',
            'pib_resenje' => 'Rješenje o registraciji kod PJ Poreske uprave',
            'pdv_resenje' => 'Rješenje o registraciji za PDV, ukoliko je PDV obveznik, odnosno potvrda da nije PDV obveznik',
            'statut' => 'Važeći Statut društva',
            'karton_potpisa' => 'Važeći karton deponovanih potpisa',
            'potvrda_neosudjivanost' => 'Potvrda Osnovnog suda da se protiv podnositeljke prijave/osnivačice ili jedne od osnivačica i izvršne direktorice ne vodi krivični postupak',
            'uvjerenje_opstina_porezi' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju lokalnih obaveza na ime podnositeljke prijave/osnivačice ili jedne od osnivačica i izvršne direktorice, ne starije od 30 dana',
            'uvjerenje_opstina_nepokretnost' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave/osnivačice ili jedne od osnivačica i izvršne direktorice, ne starije od 30 dana',
            'potvrda_zavod_nezaposleni' => 'Potvrda Zavoda za zapošljavanje da se nalazi na evidenciji nezaposlenih lica duže od 12 mjeseci',
            'predracuni_nabavka' => 'Predračuni za planiranu nabavku',
        ];
    }

    /**
     * PO-adopted labels for unregistered planned commercial company / započinjanje.
     *
     * @return array<string, string>
     */
    public static function unregisteredStartingCommercialCompanyDocumentLabels(): array
    {
        return [
            'licna_karta' => 'Ovjerena kopija lične karte podnositeljke prijave',
            'potvrda_neosudjivanost' => 'Potvrda Osnovnog suda da se protiv podnositeljke prijave ne vodi krivični postupak',
            'uvjerenje_opstina_porezi' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju lokalnih obaveza na ime podnositeljke prijave, ne starije od 30 dana',
            'uvjerenje_opstina_nepokretnost' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave, ne starije od 30 dana',
            'potvrda_zavod_nezaposleni' => 'Potvrda Zavoda za zapošljavanje da se nalazi na evidenciji nezaposlenih lica duže od 12 mjeseci',
            'predracuni_nabavka' => 'Predračuni za planiranu nabavku',
        ];
    }

    /**
     * @return array{obrazac_1b: string, obrazac_2: string}
     */
    public static function startingCommercialCompanyFormTitles(): array
    {
        return [
            'obrazac_1b' => 'Obrazac 1b – privredno društvo',
            'obrazac_2' => 'Obrazac 2 – Biznis plan',
        ];
    }

    public static function usesStartingCommercialCompanyLabels(
        ?string $applicantType,
        ?string $businessStage
    ): bool {
        return in_array($applicantType, ['doo', 'ostalo', 'privredno_drustvo'], true)
            && $businessStage === 'započinjanje';
    }

    public static function usesRegisteredStartingCommercialCompanyLabels(
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): bool {
        return self::usesStartingCommercialCompanyLabels($applicantType, $businessStage)
            && (bool) $isRegistered;
    }

    public static function usesUnregisteredStartingCommercialCompanyLabels(
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): bool {
        return self::usesStartingCommercialCompanyLabels($applicantType, $businessStage)
            && ! (bool) $isRegistered;
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function overlayStartingCommercialCompanyLabels(
        array $labels,
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): array {
        if (self::usesRegisteredStartingCommercialCompanyLabels($applicantType, $businessStage, $isRegistered)) {
            return array_merge($labels, self::registeredStartingCommercialCompanyDocumentLabels());
        }

        if (self::usesUnregisteredStartingCommercialCompanyLabels($applicantType, $businessStage, $isRegistered)) {
            return array_merge($labels, self::unregisteredStartingCommercialCompanyDocumentLabels());
        }

        return $labels;
    }

    /**
     * PO-adopted labels for registered commercial company / razvoj (DOO/AD/OD/KD).
     *
     * @return array<string, string>
     */
    public static function registeredDevelopingCommercialCompanyDocumentLabels(): array
    {
        return [
            'licna_karta' => 'Ovjerena kopija lične karte osnivačice ili jedne od osnivačica i izvršne direktorice',
            'crps_resenje' => 'Rješenje o upisu u Centralni registar privrednih subjekata (CRPS)',
            'pib_resenje' => 'Rješenje o registraciji kod PJ Poreske uprave',
            'pdv_resenje' => 'Rješenje o registraciji za PDV, ukoliko je PDV obveznik, odnosno potvrda da nije PDV obveznik',
            'statut' => 'Važeći Statut društva',
            'karton_potpisa' => 'Važeći karton deponovanih potpisa',
            'godisnji_racuni' => 'Kompletan set godišnjih računa za prethodnu godinu: bilans stanja, bilans uspjeha, analitika kupaca i dobavljača; ukoliko društvo nema analitiku kupaca jer posluje isključivo sa fizičkim licima i naplatu vrši neposredno preko fiskalne kase, dostavlja periodični izvještaj fiskalne kase',
            'potvrda_neosudjivanost' => 'Potvrda Osnovnog suda da se protiv osnivačice ili jedne od osnivačica i izvršne direktorice i društva ne vodi krivični postupak',
            'uvjerenje_opstina_porezi' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju lokalnih obaveza na ime osnivačice ili jedne od osnivačica i izvršne direktorice i društva, ne starije od 30 dana',
            'uvjerenje_opstina_nepokretnost' => 'Uvjerenje nadležnog organa lokalne uprave o urednom izmirivanju poreza na nepokretnost na ime osnivačice ili jedne od osnivačica i izvršne direktorice i društva, ne starije od 30 dana',
            'potvrda_upc_porezi' => 'Potvrda Poreske uprave o urednom izmirivanju poreza i doprinosa na ime osnivačice ili jedne od osnivačica i izvršne direktorice i društva, ne starija od 30 dana',
            'ioppd_obrazac' => 'IOPPD obrazac za posljednji mjesec',
            'potvrda_zavod_nezaposleni' => 'Potvrda Zavoda za zapošljavanje da se nalazi na evidenciji nezaposlenih lica duže od 12 mjeseci',
            'predracuni_nabavka' => 'Predračuni za planiranu nabavku',
        ];
    }

    /**
     * @return array{obrazac_1b: string, obrazac_2: string}
     */
    public static function developingCommercialCompanyFormTitles(): array
    {
        return self::startingCommercialCompanyFormTitles();
    }

    public static function usesDevelopingCommercialCompanyLabels(
        ?string $applicantType,
        ?string $businessStage
    ): bool {
        return in_array($applicantType, ['doo', 'ostalo'], true)
            && $businessStage === 'razvoj';
    }

    public static function usesRegisteredDevelopingCommercialCompanyLabels(
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): bool {
        return self::usesDevelopingCommercialCompanyLabels($applicantType, $businessStage)
            && (bool) $isRegistered;
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function overlayDevelopingCommercialCompanyLabels(
        array $labels,
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): array {
        if (!self::usesRegisteredDevelopingCommercialCompanyLabels($applicantType, $businessStage, $isRegistered)) {
            return $labels;
        }

        return array_merge($labels, self::registeredDevelopingCommercialCompanyDocumentLabels());
    }

    /**
     * Contextual PO labels: Preduzetnica overlays, then company start, then company / razvoj.
     *
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function overlayContextualDocumentLabels(
        array $labels,
        ?string $applicantType,
        ?string $businessStage,
        mixed $isRegistered
    ): array {
        return self::overlayDevelopingCommercialCompanyLabels(
            self::overlayStartingCommercialCompanyLabels(
                self::overlayRegisteredPreduzetnicaContextualLabels(
                    $labels,
                    $applicantType,
                    $businessStage,
                    $isRegistered
                ),
                $applicantType,
                $businessStage,
                $isRegistered
            ),
            $applicantType,
            $businessStage,
            $isRegistered
        );
    }

    public const CANONICAL_FINAL_JMBG_LOCKED_MESSAGE = 'JMBG podnosioca je zaključan konačnom predajom prijave i ne može se mijenjati.';

    /**
     * KN-SYNC-008: frozen once a canonical outcome for this application is confirmed.
     *
     * @var list<string>
     */
    public const CANONICAL_OUTCOME_LOCKED_FIELDS = [
        'status',
        'approved_amount',
        'rejection_reason',
        'final_score',
        'final_score_calc',
        'ranking_position',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $application) {
            if ($application->isDirty(self::CANONICAL_OUTCOME_LOCKED_FIELDS) && $application->isCanonicalProfile()) {
                $confirmedOutcome = CanonicalOutcome::query()
                    ->where('application_id', $application->id)
                    ->whereNotNull('confirmed_at')
                    ->first(['final_ranking_id']);
                if ($confirmedOutcome !== null) {
                    $dirtyLocked = array_intersect(
                        array_keys($application->getDirty()),
                        self::CANONICAL_OUTCOME_LOCKED_FIELDS,
                    );
                    $terminalStatus = ['status', 'approved_amount', 'rejection_reason'];
                    $awaitingFinalRanking = $confirmedOutcome->final_ranking_id === null
                        && array_diff($dirtyLocked, $terminalStatus) === [];
                    if (! $awaitingFinalRanking) {
                        throw new \LogicException(CanonicalOutcome::CONFIRMED_MESSAGE);
                    }
                }
            }

            // JmbDualWrite (saving) touches the encrypted column only when the logical JMBG changes or is cleared;
            // plaintext retirement leaves it untouched.
            if ($application->isDirty('applicant_jmbg_encrypted')
                && $application->getOriginal('applicant_jmbg_encrypted') !== null
                && $application->getOriginal('status') !== 'draft'
                && $application->isCanonicalProfile()) {
                throw new \LogicException(self::CANONICAL_FINAL_JMBG_LOCKED_MESSAGE);
            }
        });
    }

    protected function performUpdate(\Illuminate\Database\Eloquent\Builder $query)
    {
        return app(\App\Services\Competitions\PmIdentityWriteGuard::class)->applicationUpdate(
            $this, fn () => parent::performUpdate($query)
        );
    }
    protected $fillable = [
        'competition_id',
        'user_id',
        'business_plan_name',
        'applicant_type',
        'company_legal_form',
        'business_stage',
        'founder_name',
        'director_name',
        'company_seat',
        'applicant_jmbg',
        'physical_person_name',
        'physical_person_jmbg',
        'physical_person_phone',
        'physical_person_email',
        'physical_person_address',
        'preduzetnik_name',
        'preduzetnik_phone',
        'preduzetnik_email',
        'preduzetnik_address',
        'doo_name',
        'doo_phone',
        'doo_email',
        'doo_address',
        'requested_amount',
        'total_budget_needed',
        'approved_amount',
        'business_area',
        'website',
        'bank_account',
        'vat_number',
        'pib',
        'crps_number',
        'registration_form',
        'previous_support_declaration',
        'is_registered',
        'accuracy_declaration',
        'status',
        'final_score',
        'bonus_training',
        'bonus_women_business_mark',
        'bonus_info_day',
        'bonus_new_business',
        'bonus_zavod_nezaposleni',
        'bonus_green_innovative',
        'youth_innovative_tech_startup',
        'youth_prior_municipal_youth_funding',
        'youth_applied_cap_percent',
        'ranking_position',
        'rejection_reason',
        'email',
        'commission_decision',
        'commission_justification',
        'commission_notes',
        'commission_decision_date',
        'commission_decision_author_member_id',
        'commission_decision_author_name',
        'signed_by_chairman',
        'commission_decision_locked_at',
        'signed_by_members',
        'submitted_at',
        'evaluated_at',
        'interview_scheduled_at',
        'redni_broj',
    ];

    protected $casts = [
        'requested_amount' => 'decimal:2',
        'total_budget_needed' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'final_score' => 'decimal:2',
        'final_score_calc' => 'decimal:10',
        'previous_support_declaration' => 'boolean',
        'is_registered' => 'boolean',
        'accuracy_declaration' => 'boolean',
        'bonus_training' => 'boolean',
        'bonus_women_business_mark' => 'boolean',
        'bonus_info_day' => 'boolean',
        'bonus_new_business' => 'boolean',
        'bonus_zavod_nezaposleni' => 'boolean',
        'bonus_green_innovative' => 'boolean',
        'bonuses_confirmed_at' => 'datetime',
        'youth_innovative_tech_startup_confirmed_at' => 'datetime',
        'youth_prior_municipal_youth_funding_confirmed_at' => 'datetime',
        'email' => 'integer',
        'submitted_at' => 'datetime',
        'evaluated_at' => 'datetime',
        'interview_scheduled_at' => 'datetime',
        'commission_decision_date' => 'date',
        'signed_by_chairman' => 'boolean',
        'commission_decision_locked_at' => 'datetime',
        'signed_by_members' => 'array',
    ];

    // Veza: aplikacija pripada konkursu
    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

    // Veza: aplikacija ima više dokumenata
    public function documents()
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    // Veza: aplikacija ima više ocjena (score)
    public function scores()
    {
        return $this->hasMany(ApplicationScore::class);
    }

    // Veza: aplikacija ima ocjene od komisije (evaluation scores)
    public function evaluationScores()
    {
        return $this->hasMany(EvaluationScore::class);
    }

    public function eliminatoryCheck()
    {
        return $this->hasOne(ApplicationEliminatoryCheck::class);
    }

    public function eliminatoryNotice()
    {
        return $this->hasOne(ApplicationEliminatoryNotice::class);
    }

    public function prigovor()
    {
        return $this->hasOne(ApplicationPrigovor::class);
    }

    public function finalClaim()
    {
        return $this->hasOne(FinalApplicationClaim::class);
    }

    public function canonicalInvestmentPlan()
    {
        return $this->hasOne(CanonicalInvestmentPlan::class);
    }

    public function canonicalApplicantForm()
    {
        return $this->hasOne(CanonicalApplicantForm::class);
    }

    public function completenessAssessments()
    {
        return $this->hasMany(ApplicationCompletenessAssessment::class);
    }

    public function complaint()
    {
        return $this->hasOne(ApplicationComplaint::class);
    }

    public function oralPresentation()
    {
        return $this->hasOne(ApplicationOralPresentation::class);
    }

    // Veza: aplikacija ima biznis plan
    public function businessPlan()
    {
        return $this->hasOne(BusinessPlan::class);
    }

    // Veza: aplikacija pripada korisniku
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bonusesConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'bonuses_confirmed_by_user_id');
    }

    public function bonusesConfirmedByCommissionMember()
    {
        return $this->belongsTo(CommissionMember::class, 'bonuses_confirmed_by_commission_member_id');
    }

    public function youthInnovativeTechStartupConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'youth_innovative_tech_startup_confirmed_by_user_id');
    }

    public function youthPriorMunicipalYouthFundingConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'youth_prior_municipal_youth_funding_confirmed_by_user_id');
    }

    // Veza: aplikacija ima izvještaje realizacije
    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    // Veza: aplikacija ima jedan ugovor
    public function contract()
    {
        return $this->hasOne(Contract::class);
    }

    /**
     * Prosječna ocjena kriterijuma = zbir pet kanonskih mjesta / 5.
     * Ne formira se dok nijesu završena sva mjesta 1–5.
     */
    public function calculateAverageScorePerCriterion(int $criterionNumber): float
    {
        $aggregate = app(\App\Services\CanonicalIndividualScoringService::class)
            ->aggregateApplication($this);

        if ($aggregate === null) {
            return 0;
        }

        return (float) ($aggregate['criterion_averages'][$criterionNumber] ?? 0);
    }

    /**
     * Konačna ocjena prijave = zbir 10 kriterijumskih prosjeka + bonus.
     * Ne formira se dok nijesu završena sva kanonska mjesta 1–5.
     */
    public function calculateFinalScore(): float
    {
        $aggregate = app(\App\Services\CanonicalIndividualScoringService::class)
            ->aggregateApplication($this);

        if ($aggregate === null) {
            return 0;
        }

        return (float) $aggregate['final_score'];
    }

    /**
     * Snapshot eligibility for Obrazac 3 „new business“ +2 bonus.
     * Uses saved applicant_type + is_registered (start-context facts),
     * not live identity and not business_stage alone.
     */
    public function isEligibleForNewBusinessBonus(): bool
    {
        return KnApplicationClassification::isEligibleForNewBusinessBonus(
            $this->applicant_type,
            (bool) $this->is_registered
        );
    }

    /**
     * Effective points for the new-business bonus (0 or 2).
     * Flag alone is insufficient when the application is not eligible.
     */
    public function newBusinessBonusPoints(): int
    {
        return ($this->bonus_new_business && $this->isEligibleForNewBusinessBonus()) ? 2 : 0;
    }

    /**
     * Vraća zbir dodatnih bodova na osnovu dodatnih kriterijuma:
     * - Prisustvo Info danu i radionici (1 bod)
     * - Novi biznis (2 boda) — only when eligible (unregistered FL planning entrepreneur/company)
     * - Evidencija Zavoda za zapošljavanje duže od 12 mjeseci (2 boda)
     * - Inovativna i/ili „zelena“ ideja (3 boda)
     */
    public function getBonusScore(): int
    {
        $bonus = 0;

        if ($this->bonus_info_day) {
            $bonus += 1;
        }
        $bonus += $this->newBusinessBonusPoints();
        if ($this->bonus_zavod_nezaposleni) {
            $bonus += 2;
        }
        if ($this->bonus_green_innovative) {
            $bonus += 3;
        }

        return $bonus;
    }

    /**
     * Proverava da li prijava zadovoljava minimum (30 bodova)
     */
    public function meetsMinimumScore(): bool
    {
        if ($this->isOmladinskoProfile()) {
            return app(\App\Services\CanonicalIndividualScoringService::class)
                ->youthMeetsMinimumScore($this);
        }

        $finalScore = $this->final_score ?? $this->calculateFinalScore();
        return $finalScore >= 30;
    }

    /**
     * Vraća ocjenu za prikaz u sekciji Ocjena.
     * - Odbijena zbog nedostatka dokumenata: 0
     * - Odbijena zbog nedostatka bodova (< 30): stvarna ocjena
     * - Ostalo: final_score ili izračunata ocjena
     */
    public function getDisplayScore(): float
    {
        if ($this->isEliminatedFromScoring()) {
            return 0;
        }
        return (float) ($this->final_score ?? $this->calculateFinalScore());
    }

    /**
     * Prijava ne prolazi potvrđenu eliminatornu provjeru Obrasca 3.
     * Kanonski izvor: application_eliminatory_checks. Ne čita documents_complete.
     */
    public function isRejectedForMissingDocuments(): bool
    {
        return $this->isEliminatoryConfirmedFail();
    }

    public function isEliminatoryConfirmedFail(): bool
    {
        return $this->eliminatoryCheck?->isConfirmedFail() === true;
    }

    public function isEliminatoryConfirmedPass(): bool
    {
        return $this->eliminatoryCheck?->isConfirmedPass() === true;
    }

    /**
     * Prijava je izvan bodovanja zbog potvrđenog Ne* dok Prigovor nije prihvaćen
     * tako da više ne postoji eliminatorni razlog.
     */
    public function isEliminatedFromScoring(): bool
    {
        if ($this->isEliminatoryConfirmedPass()) {
            return false;
        }

        $this->loadMissing('prigovor');
        if ($this->prigovor?->liftsEliminatoryBar() === true) {
            return false;
        }

        return $this->isEliminatoryConfirmedFail();
    }

    public function scopeWhereEliminatoryScoringNotBlocked($query)
    {
        return $query->where(function ($outer) {
            $outer->whereDoesntHave('eliminatoryCheck', function ($q) {
                $q->whereNotNull('confirmed_at')
                    ->where(function ($inner) {
                        $inner->where('criterion_1', false)
                            ->orWhere('criterion_2', false)
                            ->orWhere('criterion_3', false);
                    });
            })->orWhereHas('prigovor', function ($q) {
                $q->where('status', ApplicationPrigovor::STATUS_PRIHVACEN)
                    ->where('eliminatory_reason_remaining', false);
            });
        });
    }

    public function scopeWhereEliminatoryScoringBlocked($query)
    {
        return $query->whereHas('eliminatoryCheck', function ($q) {
            $q->whereNotNull('confirmed_at')
                ->where(function ($inner) {
                    $inner->where('criterion_1', false)
                        ->orWhere('criterion_2', false)
                        ->orWhere('criterion_3', false);
                });
        })->whereDoesntHave('prigovor', function ($q) {
            $q->where('status', ApplicationPrigovor::STATUS_PRIHVACEN)
                ->where('eliminatory_reason_remaining', false);
        });
    }

    public const DECISION_IDENTITY_REGISTERED_NAME_MISSING =
        'Odluka se ne može generisati jer prijavi nedostaje registrovani naziv.';

    public const DECISION_IDENTITY_REPRESENTATION_MISSING =
        'Odluka se ne može generisati jer nije upisano ko zastupa privredno društvo.';

    public const DECISION_IDENTITY_LEGAL_FORM_CONTRADICTS =
        'Odluka se ne može generisati jer se pravni oblik prijave i registrovani oblik ne slažu.';

    public const DECISION_IDENTITY_APPLICANT_NAME_MISSING =
        'Odluka se ne može generisati jer prijavi nedostaje ime podnositeljke.';

    /**
     * Razlog zašto se nova odluka ne smije generisati. Pregled već zatvorenog konkursa ovo ne poziva.
     */
    public function decisionIdentityBlockReason(): ?string
    {
        $this->loadMissing(['user.identity.legalEntity']);

        if ($this->applicant_type === 'fizicko_lice') {
            return $this->cleanDecisionPersonName($this->physical_person_name) !== null
                ? null
                : self::DECISION_IDENTITY_APPLICANT_NAME_MISSING;
        }

        if (in_array($this->applicant_type, ['preduzetnica', 'preduzetnik'], true)) {
            return $this->cleanDecisionPersonName($this->preduzetnik_name) !== null
                ? null
                : self::DECISION_IDENTITY_APPLICANT_NAME_MISSING;
        }

        if (! in_array($this->applicant_type, ['doo', 'ostalo', 'privredno_drustvo'], true)) {
            return self::DECISION_IDENTITY_APPLICANT_NAME_MISSING;
        }

        if (! $this->is_registered) {
            return $this->cleanDecisionPersonName($this->doo_name) !== null
                ? null
                : self::DECISION_IDENTITY_APPLICANT_NAME_MISSING;
        }

        if ($this->decisionLegalFormConflict()) {
            return self::DECISION_IDENTITY_LEGAL_FORM_CONTRADICTS;
        }

        if ($this->registeredCompanyLegalName() === null) {
            return self::DECISION_IDENTITY_REGISTERED_NAME_MISSING;
        }

        if ($this->cleanDecisionPersonName($this->director_name) === null) {
            return self::DECISION_IDENTITY_REPRESENTATION_MISSING;
        }

        return null;
    }

    /**
     * Tekst podnositeljke u odluci. Ne dodaje pravni oblik na naziv i ne uzima ime sa korisničkog naloga.
     */
    public function getApplicantDisplayForDecision(): string
    {
        $this->loadMissing(['user.identity.legalEntity']);

        if ($this->applicant_type === 'fizicko_lice') {
            return $this->cleanDecisionPersonName($this->physical_person_name)
                ?? 'Ime podnositeljke nije upisano u prijavi.';
        }

        if ($this->applicant_type === 'preduzetnica') {
            $name = $this->cleanDecisionPersonName($this->preduzetnik_name);

            return $name !== null
                ? 'Preduzetnica '.$name.'.'
                : 'Ime preduzetnice nije upisano u prijavi.';
        }

        if ($this->applicant_type === 'preduzetnik') {
            $name = $this->cleanDecisionPersonName($this->preduzetnik_name);

            return $name !== null
                ? 'Preduzetnik '.$name.'.'
                : 'Ime podnositeljke nije upisano u prijavi.';
        }

        if (! in_array($this->applicant_type, ['doo', 'ostalo', 'privredno_drustvo'], true)) {
            return 'Identitet podnositeljke nije utvrđen.';
        }

        if (! $this->is_registered) {
            return $this->cleanDecisionPersonName($this->doo_name)
                ?? 'Ime podnositeljke nije upisano u prijavi.';
        }

        if ($this->decisionLegalFormConflict()) {
            return 'Pravni oblik prijave i registrovani oblik se ne slažu.';
        }

        $legalName = $this->registeredCompanyLegalName();
        if ($legalName === null) {
            return 'Registrovani naziv nije upisan.';
        }

        return $this->formatRegisteredCompanyForDecision($legalName);
    }

    private function formatRegisteredCompanyForDecision(string $legalName): string
    {
        $head = $legalName;
        $formLabel = $this->decisionLegalFormLabel();
        if ($formLabel !== null && ! str_contains(mb_strtolower($legalName), mb_strtolower($formLabel))) {
            $head .= ', pravni oblik: '.$formLabel;
        }

        $founder = $this->cleanDecisionPersonName($this->founder_name);
        $director = $this->cleanDecisionPersonName($this->director_name);
        $samePerson = $founder !== null
            && $director !== null
            && mb_strtolower($founder) === mb_strtolower($director);

        if ($samePerson) {
            return $head.', koga zastupa osnivačica i izvršna direktorica '.$founder.'.';
        }

        if ($director !== null && $founder !== null) {
            return $head.', koga zastupa izvršna direktorica '.$director.'. Osnivačica: '.$founder.'.';
        }

        if ($director !== null) {
            return $head.', koga zastupa izvršna direktorica '.$director.'.';
        }

        if ($founder !== null) {
            return $head.'. Osnivačica: '.$founder.'.';
        }

        return $head.'.';
    }

    private function decisionLegalFormLabel(): ?string
    {
        $code = $this->decisionCommercialFormCode();
        if ($code === null || $code === \App\Support\KnCommercialCompanyForm::DOO) {
            $registration = $this->cleanDecisionPersonName($this->registration_form);
            if ($code === null && $registration !== null && $this->applicant_type !== 'doo') {
                return $registration;
            }

            return null;
        }

        return \App\Support\KnCommercialCompanyForm::registrationFormLabel($code);
    }

    private function decisionCommercialFormCode(): ?string
    {
        if (\App\Support\KnCommercialCompanyForm::isValid($this->company_legal_form)) {
            return (string) $this->company_legal_form;
        }

        return \App\Support\KnCommercialCompanyForm::fromRegistrationForm(
            is_string($this->registration_form) ? $this->registration_form : null
        );
    }

    private function decisionLegalFormConflict(): bool
    {
        $companyCode = \App\Support\KnCommercialCompanyForm::isValid($this->company_legal_form)
            ? (string) $this->company_legal_form
            : null;
        $registrationCode = \App\Support\KnCommercialCompanyForm::fromRegistrationForm(
            is_string($this->registration_form) ? $this->registration_form : null
        );

        if ($companyCode !== null && $registrationCode !== null && $companyCode !== $registrationCode) {
            return true;
        }

        $applicationCode = $companyCode ?? $registrationCode;
        $identityForm = $this->user?->identity?->legalEntity?->legal_form;
        $identityForm = is_string($identityForm) && $identityForm !== '' ? $identityForm : null;

        if ($applicationCode !== null && $identityForm !== null && $applicationCode !== $identityForm) {
            return true;
        }

        if ($this->applicant_type === 'doo') {
            if ($applicationCode !== null && $applicationCode !== \App\Support\KnCommercialCompanyForm::DOO) {
                return true;
            }

            if ($identityForm !== null && $identityForm !== \App\Support\KnCommercialCompanyForm::DOO) {
                return true;
            }
        }

        return false;
    }

    private function registeredCompanyLegalName(): ?string
    {
        return $this->cleanDecisionPersonName($this->user?->identity?->legalEntity?->legal_name);
    }

    private function cleanDecisionPersonName(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $name = trim($value);

        return $name === '' ? null : $name;
    }

    /**
     * Proverava da li su svi članovi komisije ocjenili prijavu
     */
    public function isFullyEvaluated(): bool
    {
        $competition = $this->competition;
        if (!$competition) {
            return false;
        }

        // Pronađi aktivnu komisiju za godinu konkursa
        $commission = \App\Models\Commission::where('year', $competition->year)
            ->where('status', 'active')
            ->first();

        if (!$commission) {
            return false;
        }

        $activeMembersCount = $commission->activeMembers()->count();
        $evaluationCount = $this->evaluationScores()->count();

        return $evaluationCount >= $activeMembersCount;
    }

    /**
     * JMBG nosioca prijave za Obrazac 1a/1b (preduzetnica, DOO, ostalo): iz prijave ili profila.
     */
    public function resolvedApplicantJmbg(): ?string
    {
        if ($this->applicant_type === 'fizicko_lice') {
            return $this->hasPhysicalPersonJmbgSnapshot()
                ? $this->physicalPersonJmbgForRead()
                : null;
        }

        if (! KnApplicationClassification::isRegisteredEntrepreneurType($this->applicant_type)
            && ! KnApplicationClassification::isM1b($this->applicant_type)) {
            return null;
        }

        if ($this->hasApplicantJmbgSnapshot()) {
            return $this->applicantJmbgForRead();
        }

        return $this->liveApplicantJmbg(
            $this->relationLoaded('user') ? $this->user : $this->user()->first()
        );
    }

    public function physicalPersonJmbgForRead(): ?string
    {
        return app(JmbEncryptedReadService::class)->readValue(
            $this->physical_person_jmbg_encrypted,
            $this->physical_person_jmbg,
            'applications',
            $this->getKey(),
            'physical_person_jmbg/physical_person_jmbg_encrypted',
        );
    }

    public function applicantJmbgForRead(): ?string
    {
        return app(JmbEncryptedReadService::class)->readValue(
            $this->applicant_jmbg_encrypted,
            $this->applicant_jmbg,
            'applications',
            $this->getKey(),
            'applicant_jmbg/applicant_jmbg_encrypted',
        );
    }

    public function hasPhysicalPersonJmbgSnapshot(): bool
    {
        return JmbEncryptedReadService::pairIsPresent(
            $this->physical_person_jmbg_encrypted,
            $this->physical_person_jmbg,
        );
    }

    public function hasApplicantJmbgSnapshot(): bool
    {
        return JmbEncryptedReadService::pairIsPresent(
            $this->applicant_jmbg_encrypted,
            $this->applicant_jmbg,
        );
    }

    private function physicalPersonJmbgIsUsable(): bool
    {
        try {
            return filled($this->physicalPersonJmbgForRead());
        } catch (JmbEncryptedReadException) {
            return false;
        }
    }

    private function liveApplicantJmbg(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        if (config('identity.canonical_read')) {
            $jmb = app(\App\Identity\Runtime\CurrentIdentityResolver::class)->viewFor($user)->jmb;

            return filled($jmb) ? $jmb : null;
        }

        $jmb = app(JmbEncryptedReadService::class)->readValue(
            $user->jmb_encrypted,
            $user->jmb,
            'users',
            $user->id,
            'jmb/jmb_encrypted',
        );

        return filled($jmb) ? $jmb : null;
    }

    /**
     * Display-only reopen value. Existing Application snapshot wins, including NULL
     * (shown empty). Profile is used only for a new Application with no snapshot row.
     * Viewing the form does not persist this value.
     */
    public static function formSnapshotDisplay(?self $application, mixed $saved, ?string $profile): string
    {
        if ($application !== null) {
            return (string) ($saved ?? '');
        }

        return (string) ($profile ?? '');
    }

    /**
     * Podnosilac ne smije mijenjati sadržaj Prijave kada nije draft,
     * ili kada je draft ali konkurs više nije otvoren za prijave.
     */
    public function isApplicantContentWriteLocked(): bool
    {
        if ($this->status !== 'draft') {
            return true;
        }

        $this->loadMissing('competition');
        $competition = $this->competition;

        return ! $competition || ! $competition->is_open;
    }

    /**
     * Proverava da li je Obrazac 1a/1b kompletno popunjen
     * (sva obavezna polja + svi obavezni checkbox-ovi)
     */
    public function isObrazacComplete(): bool
    {
        $businessAreaMissing = $this->isOmladinskoProfile()
            ? (! is_string($this->business_area) || trim($this->business_area) === '')
            : ! $this->business_area;

        // Proveri osnovna obavezna polja (bez finansijskih iznosa – oni se više ne unose u Obrazac 1a/1b)
        if (!$this->business_plan_name || 
            !$this->applicant_type || 
            !$this->business_stage || 
            $businessAreaMissing) {
            return false;
        }

        // Proveri polja specifična za tip podnosioca
        if ($this->applicant_type === 'fizicko_lice') {
            if (!$this->physical_person_name ||
                !$this->physicalPersonJmbgIsUsable() ||
                !$this->physical_person_phone ||
                !$this->physical_person_email ||
                !$this->physical_person_address) {
                return false;
            }
        } elseif ($this->applicant_type === 'preduzetnica' || $this->applicant_type === 'preduzetnik') {
            if (!$this->preduzetnik_name ||
                !$this->preduzetnik_phone ||
                !$this->preduzetnik_email ||
                !$this->preduzetnik_address) {
                return false;
            }
        } elseif ($this->applicant_type === 'doo' || $this->applicant_type === 'ostalo' || $this->applicant_type === 'privredno_drustvo') {
            if (!$this->doo_name ||
                !$this->doo_phone ||
                !$this->doo_email ||
                !$this->doo_address) {
                return false;
            }
            if ($this->is_registered && (
                !$this->founder_name ||
                !$this->director_name ||
                !$this->company_seat
            )) {
                return false;
            }
        }

        if (in_array($this->applicant_type, ['preduzetnica', 'preduzetnik', 'doo', 'ostalo', 'privredno_drustvo'], true)) {
            try {
                $jmbg = $this->resolvedApplicantJmbg();
            } catch (JmbEncryptedReadException) {
                return false;
            }
            if (!$jmbg || !preg_match('/^[0-9]{13}$/', (string) $jmbg)) {
                return false;
            }
        }

        // Oblik registracije, CRPS i PIB su obavezni samo kada je biznis registrovan
        if ($this->is_registered) {
            if (!$this->registration_form || !$this->crps_number || !$this->pib) {
                return false;
            }
            if (!preg_match(\App\Support\Pib::REGEX, (string) $this->pib)) {
                return false;
            }
        }

        // Izjava o tačnosti je obavezna za sve tipove prijave
        if (!$this->accuracy_declaration) {
            return false;
        }

        return true;
    }

    /**
     * Traženi iznos za prikaz na statusu prijave (biznis plan ili sačuvana vrijednost na prijavi).
     */
    public function displayRequestedAmount(): ?float
    {
        $fromPlan = $this->businessPlan?->resolvedRequestedAmount();
        if ($fromPlan !== null && $fromPlan > 0) {
            return $fromPlan;
        }

        if ($this->requested_amount !== null && (float) $this->requested_amount > 0) {
            return (float) $this->requested_amount;
        }

        return null;
    }

    /**
     * Potrebna sredstva za realizaciju biznis ideje (pitanje 21 u biznis planu).
     */
    public function displayRequiredFunds(): ?float
    {
        $fromPlan = $this->businessPlan?->resolvedRequiredAmount();
        if ($fromPlan !== null && $fromPlan > 0) {
            return $fromPlan;
        }

        if ($this->total_budget_needed !== null && (float) $this->total_budget_needed > 0) {
            return (float) $this->total_budget_needed;
        }

        return null;
    }

    /**
     * Ukupan budžet konkursa (definisan pri kreiranju konkursa).
     */
    public function displayCompetitionBudget(): ?float
    {
        $budget = $this->competition?->budget;

        if ($budget === null) {
            return null;
        }

        return (float) $budget;
    }

    /**
     * @deprecated Koristiti displayRequiredFunds()
     */
    public function displayTotalBudget(): ?float
    {
        return $this->displayRequiredFunds();
    }

    /**
     * Proverava da li prijava ima sve obavezne dokumente
     */
    public function hasAllRequiredDocuments(): bool
    {
        $requiredDocs = $this->getStrictlyRequiredDocuments();
        $uploadedDocs = $this->documents()
            ->where('is_required', true)
            ->pluck('document_type')
            ->toArray();

        foreach ($requiredDocs as $docType) {
            if (!in_array($docType, $uploadedDocs)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Dokumenti koji se prikazuju u listi obavezne dokumentacije, ali nisu obavezni za podnošenje prijave
     * (npr. potvrda Zavoda za dodatne bodove).
     */
    public static function getConditionallyRequiredDocumentTypes(): array
    {
        return [self::DOCUMENT_POTVRDA_ZAVOD_NEZAPOSLENI];
    }

    public function isOmladinskoProfile(): bool
    {
        $this->loadMissing('competition');

        return $this->competition?->type === 'omladinsko';
    }

    public function omladinskoDocumentPackage(): ?KnOmladinskoDocumentPackage
    {
        if (! $this->isOmladinskoProfile()) {
            return null;
        }

        return KnOmladinskoDocumentPackage::forApplication($this);
    }

    public function isCanonicalProfile(): bool
    {
        $this->loadMissing('competition');

        return $this->competition?->type === CompetitionProfileResolver::TYPE_CANONICAL;
    }

    /**
     * Canonical čl.14 catalog for the chosen legal form; null outside the canonical profile.
     */
    public function canonicalDocumentCatalog(): ?CanonicalDocumentCatalog
    {
        if (! $this->isCanonicalProfile()) {
            return null;
        }

        return CanonicalDocumentCatalog::forApplication($this);
    }

    /**
     * @return list<string>
     */
    public function allowedUploadDocumentTypes(): array
    {
        $catalog = $this->canonicalDocumentCatalog();
        if ($catalog !== null) {
            return $catalog->uploadTypes();
        }

        $package = $this->omladinskoDocumentPackage();
        if ($package !== null) {
            return $package->displayedDocumentTypes();
        }

        return self::ZENSKO_UPLOAD_DOCUMENT_TYPES;
    }

    public static function getZavodNezaposleniDocumentLabel(): string
    {
        return 'Potvrda Zavoda za zapošljavanje Crne Gore da se podnositeljka prijave nalazi na evidenciji nezaposlenih lica duže od 12 mjeseci (ukoliko ostvaruje pravo na dodatne bodove po tom osnovu)';
    }

    /**
     * Obavezni dokumenti bez uslovnih stavki (za provjeru kompletnosti prijave).
     */
    public function getStrictlyRequiredDocuments(): array
    {
        $catalog = $this->canonicalDocumentCatalog();
        if ($catalog !== null) {
            $evidenceByType = [];
            $evidence = CanonicalDocumentEvidence::query()->where('application_id', $this->id)->get();
            foreach ($evidence as $row) {
                $evidenceByType[$row->document_type] = $row;
            }

            return $catalog->requiredUploadTypes(
                CanonicalApplicantForm::query()->where('application_id', $this->id)->first(),
                $evidenceByType,
                now(),
            );
        }

        $package = $this->omladinskoDocumentPackage();
        if ($package !== null) {
            return $package->strictlyRequiredDocumentTypes();
        }

        return array_values(array_diff(
            $this->getRequiredDocuments(),
            self::getConditionallyRequiredDocumentTypes()
        ));
    }

    /**
     * Tipovi obaveznih dokumenata koji nisu priloženi.
     *
     * @return list<string>
     */
    public function getMissingRequiredDocumentTypes(): array
    {
        $uploadedDocs = $this->relationLoaded('documents')
            ? $this->documents->pluck('document_type')->toArray()
            : $this->documents()->pluck('document_type')->toArray();

        return array_values(array_diff($this->getStrictlyRequiredDocuments(), $uploadedDocs));
    }

    /**
     * Nazivi nedostajućih obaveznih dokumenata (za mail i prikaz).
     *
     * @return list<string>
     */
    public function getMissingRequiredDocumentLabels(): array
    {
        $labels = $this->getDocumentLabelsMap();

        return array_values(array_map(
            fn (string $docType) => $labels[$docType] ?? $docType,
            $this->getMissingRequiredDocumentTypes()
        ));
    }

    /**
     * Mapa tipova dokumenata na nazive prema tipu prijave (Odluka, čl. 13).
     *
     * @return array<string, string>
     */
    public function getDocumentLabelsMap(): array
    {
        $catalog = $this->canonicalDocumentCatalog();
        if ($catalog !== null) {
            return $catalog->labels();
        }

        $package = $this->omladinskoDocumentPackage();
        if ($package !== null) {
            return $package->labels();
        }

        $isPreduzetnica = in_array($this->applicant_type, ['preduzetnica', 'fizicko_lice'], true);
        $isDooOstalo = in_array($this->applicant_type, ['doo', 'ostalo'], true);
        $isZapocinjanje = $this->business_stage === 'započinjanje';
        $isRazvoj = $this->business_stage === 'razvoj';

        $documentLabels = [];
        $documentLabels['potvrda_zavod_nezaposleni'] = self::getZavodNezaposleniDocumentLabel();
        $documentLabels['licna_karta'] = ($isDooOstalo && $isRazvoj)
            ? 'Ovjerenu kopiju lične karte osnivačice ili jedne od osnivačica i izvršne direktorice'
            : (($isDooOstalo && $isZapocinjanje) ? 'Ovjerenu kopiju lične karte' : 'Ovjerena kopija lične karte');
        $documentLabels['crps_resenje'] = 'Rješenje o upisu u CRPS' . (($isPreduzetnica && $isZapocinjanje) ? ' (ukoliko ima registrovanu djelatnost)' : (($isDooOstalo && $isZapocinjanje) ? ' (ukoliko ima registrovanu djelatnost)' : ''));
        if ($isPreduzetnica && $isZapocinjanje) {
            $documentLabels['pib_resenje'] = 'Rješenje o registraciji PJ Poreske uprave (ukoliko ima registrovanu djelatnost)';
        } elseif ($isDooOstalo && ($isZapocinjanje || $isRazvoj)) {
            $documentLabels['pib_resenje'] = 'Rješenje o registraciji PJ Poreske uprave' . ($isZapocinjanje ? ' (ukoliko ima registrovanu djelatnost)' : '');
        } elseif ($isPreduzetnica && $isRazvoj) {
            $documentLabels['pib_resenje'] = 'Rješenje o registraciji PJ Poreske uprave';
        } else {
            $documentLabels['pib_resenje'] = 'Rješenje o registraciji PJ Uprave prihoda i carina';
        }
        if ($isPreduzetnica && $isZapocinjanje) {
            $documentLabels['pdv_resenje'] = 'Rješenje o registraciji za PDV (ukoliko ima registrovanu djelatnost i ako je obveznik PDV-a) ili potvrdu da nije PDV obveznik (ukoliko nije PDV obveznik)';
        } elseif ($isPreduzetnica && $isRazvoj) {
            $documentLabels['pdv_resenje'] = 'Rješenje o registraciji za PDV (ako je obveznik PDV-a) ili potvrdu da nije PDV obveznik (ukoliko nije PDV obveznik)';
        } elseif ($isDooOstalo && $isZapocinjanje) {
            $documentLabels['pdv_resenje'] = 'Rješenje o registraciji za PDV (ukoliko ima registrovanu djelatnost i ako je obveznik PDV-a) ili potvrdu da nije PDV obveznik (ukoliko nije PDV obveznik)';
        } elseif ($isDooOstalo && $isRazvoj) {
            $documentLabels['pdv_resenje'] = 'Rješenje o registraciji za PDV (ako je obveznik PDV-a) ili potvrdu da nije PDV obveznik (ukoliko nije PDV obveznik)';
        } else {
            $documentLabels['pdv_resenje'] = 'Rješenje o registraciji za PDV' . ($isRazvoj ? ' (ako je obveznik PDV-a)' : '');
        }
        $documentLabels['statut'] = ($isDooOstalo && $isZapocinjanje) ? 'Važeći Statut društva (ukoliko ima registrovanu djelatnost)' : 'Važeći Statut društva';
        $documentLabels['karton_potpisa'] = ($isDooOstalo && $isZapocinjanje) ? 'Važeći karton deponovanih potpisa (ukoliko ima registrovanu djelatnost)' : 'Važeći karton deponovanih potpisa';
        $documentLabels['potvrda_neosudjivanost'] = ($this->applicant_type === 'preduzetnica' && $isRazvoj)
            ? 'Potvrda da se ne vodi krivični postupak na ime preduzetnice izdatu od Osnovnog suda'
            : ($isPreduzetnica
                ? 'Potvrda da se ne vodi krivični postupak na ime podnositeljke prijave odnosno preduzetnice izdatu od Osnovnog suda'
                : (($isDooOstalo && $isZapocinjanje)
                    ? 'Potvrda da se ne vodi krivični postupak na ime podnositeljke prijave odnosno osnivačice ili jedne od osnivačica i izvršne direktorice izdatu od strane Osnovnog suda'
                    : (($isDooOstalo && $isRazvoj)
                        ? 'Potvrda da se ne vodi krivični postupak na ime društva i na ime osnivačice ili jedne od osnivačica i izvršne direktorice izdatu od strane Osnovnog suda'
                        : 'Potvrda o neosuđivanosti')));
        if ($this->applicant_type === 'preduzetnica' && $isRazvoj) {
            $documentLabels['uvjerenje_opstina_porezi'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime preduzetnice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
        } elseif ($isPreduzetnica && ($isZapocinjanje || $isRazvoj)) {
            $documentLabels['uvjerenje_opstina_porezi'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime podnositeljke prijave odnosno preduzetnice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
        } elseif ($isDooOstalo && $isRazvoj) {
            $documentLabels['uvjerenje_opstina_porezi'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime osnivačice ili jedne od osnivačica i izvršne direktorice i na ime društva po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
        } elseif ($isDooOstalo && $isZapocinjanje) {
            $documentLabels['uvjerenje_opstina_porezi'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na ime podnositeljke prijave odnosno osnivačice ili jedne od osnivačica i izvršne direktorice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
        } else {
            $documentLabels['uvjerenje_opstina_porezi'] = 'Uvjerenje od organa lokalne uprave o urednom izmirivanju poreza na ime preduzetnice po osnovu prireza porezu, članskog doprinosa, lokalnih komunalnih taksi i naknada';
        }
        if ($this->applicant_type === 'preduzetnica' && $isRazvoj) {
            $documentLabels['uvjerenje_opstina_nepokretnost'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime preduzetnice';
        } elseif ($isPreduzetnica) {
            $documentLabels['uvjerenje_opstina_nepokretnost'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave odnosno preduzetnice';
        } elseif ($isDooOstalo && $isRazvoj) {
            $documentLabels['uvjerenje_opstina_nepokretnost'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime osnivačice ili jedne od osnivačica i izvršne direktorice i na ime društva';
        } elseif ($isDooOstalo && $isZapocinjanje) {
            $documentLabels['uvjerenje_opstina_nepokretnost'] = 'Uvjerenje od organa lokalne uprave, ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost na ime podnositeljke prijave odnosno osnivačice ili jedne od osnivačica i izvršne direktorice';
        } else {
            $documentLabels['uvjerenje_opstina_nepokretnost'] = 'Uvjerenje od organa lokalne uprave o urednom izmirivanju poreza na nepokretnost na ime preduzetnice';
        }
        $documentLabels['potvrda_upc_porezi'] = ($this->applicant_type === 'preduzetnica' && $isRazvoj)
            ? 'Potvrda Poreske uprave o urednom izmirivanju poreza i doprinosa ne stariju od 30 dana, na ime preduzetnice'
            : (($isPreduzetnica && $isRazvoj)
                ? 'Potvrda Poreske uprave o urednom izmirivanju poreza i doprinosa ne stariju od 30 dana na ime preduzetnika'
                : (($isDooOstalo && $isRazvoj)
                    ? 'Potvrdu Poreske uprave o urednom izmirivanju poreza i doprinosa ne stariju od 30 dana, na ime osnivačice ili jedne od osnivačica i izvršne direktorice i na ime društva'
                    : 'Potvrda Uprave za javne prihode o urednom izmirivanju poreza'));
        $documentLabels['ioppd_obrazac'] = ($this->applicant_type === 'preduzetnica' && $isRazvoj)
            ? 'Odgovarajući obrazac ovjeren od strane Poreske uprave za poslijednji mjesec uplate poreza i doprinosa za zaposlene, kao dokaz o broju zaposlenih (IOPPD Obrazac) ili potvrdu ovjerenu od strane Poreske uprave da preduzetnica nema zaposlenih'
            : (($isPreduzetnica && $isRazvoj)
                ? 'Odgovarajući obrazac za posljednji mjesec uplate poreza i doprinosa za zaposlene, kao dokaz o broju zaposlenih (IOPPD Obrazac) ili potvrdu ovjerenu od Poreske uprave'
                : (($isDooOstalo && $isRazvoj)
                    ? 'Odgovarajući obrazac za poslijednji mjesec uplate poreza i doprinosa za zaposlene ovjeren od strane Poreske uprave, kao dokaz o broju zaposlenih (IOPPD Obrazac)'
                    : 'Obrazac IOPPD'));
        $documentLabels['godisnji_racuni'] = $isDooOstalo
            ? 'Komplet obrazaca za godišnje račune (Bilans stanja, Bilans uspjeha, Analitika kupaca i Analitika dobavljača) za prethodnu godinu. Napomena: U slučaju da preduzetnica/društvo ne vodi analitiku kupaca tj. posluje isključivo sa fizičkim licima i naplata se vrši odmah putem registar kase, preduzetnica/društvo ima obavezu dostaviti periodični izvještaj sa registar kase'
            : 'Godišnji računi';
        $documentLabels['izvjestaj_registar_kase'] = 'Izvještaj sa registra kase';
        $documentLabels['izvjestaj_realizacija'] = 'Izvještaj o realizaciji';
        $documentLabels['finansijski_izvjestaj'] = 'Finansijski izvještaj';
        $documentLabels['dokaz_ziro_racun'] = ($this->applicant_type === 'preduzetnica' && $isRazvoj)
            ? 'Dokaz o broju poslovnog žiro računa preduzetnice'
            : (($this->applicant_type === 'preduzetnica' && $isZapocinjanje)
                ? 'Dokaz o broju poslovnog žiro računa preduzetnice (ukoliko ima registrovanu djelatnost)'
                : 'Dokaz o broju poslovnog žiro računa preduzetnice');
        $documentLabels['predracuni_nabavka'] = $isDooOstalo ? 'Predračune za planiranu nabavku' : 'Predračuni za planiranu nabavku';
        $documentLabels['ostalo'] = 'Ostalo';

        return self::overlayContextualDocumentLabels(
            $documentLabels,
            $this->applicant_type,
            $this->business_stage,
            $this->is_registered
        );
    }

    private static function insertZavodNezaposleniDocument(array $documents, string $applicantType, ?string $businessStage): array
    {
        if (!$businessStage
            || !in_array($businessStage, ['započinjanje', 'razvoj'], true)
            || !in_array($applicantType, ['preduzetnica', 'doo', 'ostalo', 'fizicko_lice'], true)
            || count($documents) === 0) {
            return $documents;
        }

        if (in_array(self::DOCUMENT_POTVRDA_ZAVOD_NEZAPOSLENI, $documents, true)) {
            return $documents;
        }

        $insertBefore = array_search('predracuni_nabavka', $documents, true);
        if ($insertBefore === false) {
            $insertBefore = count($documents) - 1;
        }

        array_splice($documents, $insertBefore, 0, [self::DOCUMENT_POTVRDA_ZAVOD_NEZAPOSLENI]);

        return $documents;
    }

    /**
     * Vraća listu obaveznih dokumenata prema tipu prijave
     * Prema Odluci, član 12
     * 
     * VAŽNO: 'fizicko_lice' = Fizičko lice BEZ registrovane djelatnosti
     *        'preduzetnica' = Fizičko lice SA registrovanom djelatnošću (preduzetnik)
     */
    public function getRequiredDocuments(): array
    {
        $catalog = $this->canonicalDocumentCatalog();
        if ($catalog !== null) {
            return $catalog->uploadTypes();
        }

        $package = $this->omladinskoDocumentPackage();
        if ($package !== null) {
            return $package->displayedDocumentTypes();
        }

        $documents = [];
        $isRegistered = $this->is_registered ?? false;
        
        // Preduzetnice koje započinju biznis (započinjanje)
        if ($this->applicant_type === 'preduzetnica' && $this->business_stage === 'započinjanje') {
            $documents = [
                'licna_karta',
                'crps_resenje',      // ukoliko ima registrovanu djelatnost
                'pib_resenje',       // ukoliko ima registrovanu djelatnost
                'pdv_resenje',       // ukoliko ima registrovanu djelatnost i ako je obveznik PDV-a, ili potvrda da nije PDV obveznik
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',  // ne starije od 30 dana, o urednom izmirivanju poreza po osnovu prireza, članskog doprinosa, lokalnih taksi i naknada
                'uvjerenje_opstina_nepokretnost',  // ne starije od 30 dana, o urednom izmirivanju poreza na nepokretnost
                'dokaz_ziro_racun',  // ukoliko ima registrovanu djelatnost
                'predracuni_nabavka',
            ];
            
            // Dokumenti vezani za registraciju samo ako ima registrovanu djelatnost (crps, pib, pdv, žiro račun)
            // U listi su svi navedeni, a obaveznost se provjerava u evaluaciji prema napomenama
            if (!$isRegistered) {
                $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'dokaz_ziro_racun']));
            }
        }
        // Preduzetnice koje planiraju razvoj poslovanja (razvoj) – prema novoj Odluci
        elseif ($this->applicant_type === 'preduzetnica' && $this->business_stage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',  // ako je obveznik PDV-a ili potvrda da nije PDV obveznik
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'dokaz_ziro_racun',
                'predracuni_nabavka',
            ];
        }
        // Društva (DOO) koja započinju biznis (započinjanje)
        // NAPOMENA: Za DOO više se NE traži "Dokaz o broju poslovnog žiro računa društva"
        elseif ($this->applicant_type === 'doo' && $this->business_stage === 'započinjanje') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'predracuni_nabavka',
            ];
            if (!$isRegistered) {
                $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'statut', 'karton_potpisa']));
            }
        }
        // Društva (DOO) koja planiraju razvoj poslovanja (razvoj)
        // NAPOMENA: Za DOO više se NE traži "Dokaz o broju poslovnog žiro računa društva"
        elseif ($this->applicant_type === 'doo' && $this->business_stage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'godisnji_racuni',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'predracuni_nabavka',
            ];
        }
        // Ostalo (druga društva) - isti dokumenti kao DOO
        // NAPOMENA: Za ova društva takođe se NE traži "Dokaz o broju poslovnog žiro računa društva"
        elseif ($this->applicant_type === 'ostalo' && $this->business_stage === 'započinjanje') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'predracuni_nabavka',
            ];
            if (!$isRegistered) {
                $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'statut', 'karton_potpisa']));
            }
        } elseif ($this->applicant_type === 'ostalo' && $this->business_stage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'godisnji_racuni',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'predracuni_nabavka',
            ];
        }
        // Fizičko lice BEZ registrovane djelatnosti
        // Ako je korisnik registrovan kao "Fizičko lice (Rezident)", tretira se kao preduzetnica
        // na osnovu business_stage (započinjanje ili razvoj)
        elseif ($this->applicant_type === 'fizicko_lice') {
            // Fizičko lice rezident - prijava kao Preduzetnica koja započinje/razvija - ista lista kao preduzetnica
            if ($this->business_stage) {
                if ($this->business_stage === 'započinjanje') {
                    $documents = [
                        'licna_karta',
                        'crps_resenje',
                        'pib_resenje',
                        'pdv_resenje',
                        'potvrda_neosudjivanost',
                        'uvjerenje_opstina_porezi',
                        'uvjerenje_opstina_nepokretnost',
                        'dokaz_ziro_racun',
                        'predracuni_nabavka',
                    ];
                    if (!$isRegistered) {
                        $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'dokaz_ziro_racun']));
                    }
                } elseif ($this->business_stage === 'razvoj') {
                    // Preduzetnica/Fizičko lice koja planira razvoj – prema Odluci (bez nepokretnosti)
                    $documents = [
                        'licna_karta',
                        'crps_resenje',
                        'pib_resenje',
                        'pdv_resenje',
                        'potvrda_neosudjivanost',
                        'uvjerenje_opstina_porezi',
                        'potvrda_upc_porezi',
                        'ioppd_obrazac',
                        'predracuni_nabavka',
                    ];
                }
            } else {
                $documents = [
                    'licna_karta',
                ];
            }
        }

        $documents = self::insertZavodNezaposleniDocument($documents, $this->applicant_type, $this->business_stage);

        // Ako je prethodno dobijala podršku, dodaj izvještaj (ne za započinjanje: ni preduzetnica/fizičko lice, ni DOO/ostalo; ne za DOO/ostalo razvoj)
        $isZapocinjanjePreduzetnik = ($this->applicant_type === 'preduzetnica' || $this->applicant_type === 'fizicko_lice') && $this->business_stage === 'započinjanje';
        $isZapocinjanjeDooOstalo = ($this->applicant_type === 'doo' || $this->applicant_type === 'ostalo') && $this->business_stage === 'započinjanje';
        $isRazvojDooOstalo = ($this->applicant_type === 'doo' || $this->applicant_type === 'ostalo') && $this->business_stage === 'razvoj';
        if ($this->previous_support_declaration && !$isZapocinjanjePreduzetnik && !$isZapocinjanjeDooOstalo && !$isRazvojDooOstalo) {
            $documents[] = 'izvjestaj_realizacija';
            $documents[] = 'finansijski_izvjestaj';
        }

        return array_values($documents); // Reindex array
    }

    /**
     * Statička metoda za generisanje liste dokumenata na osnovu tipa prijave i faze biznisa
     * Koristi se za prikaz liste dokumenata prije nego što korisnik krene u prijavu
     */
    public static function getRequiredDocumentsForType(string $applicantType, string $businessStage, bool $isRegistered = false, ?string $competitionType = null): array
    {
        if ($competitionType === 'omladinsko') {
            return KnOmladinskoDocumentPackage::resolve($applicantType, $businessStage, $isRegistered)
                ->displayedDocumentTypes();
        }

        $documents = [];
        
        // Preduzetnice koje započinju biznis (započinjanje)
        if ($applicantType === 'preduzetnica' && $businessStage === 'započinjanje') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'dokaz_ziro_racun',
                'predracuni_nabavka',
            ];
            if (!$isRegistered) {
                $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'dokaz_ziro_racun']));
            }
        }
        // Preduzetnice koje planiraju razvoj poslovanja (razvoj) – prema novoj Odluci
        elseif ($applicantType === 'preduzetnica' && $businessStage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'dokaz_ziro_racun',
                'predracuni_nabavka',
            ];
        }
        // Fizičko lice – razvoj (ista lista kao preduzetnica razvoj)
        elseif ($applicantType === 'fizicko_lice' && $businessStage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'predracuni_nabavka',
            ];
        }
        // Društva (DOO) koja započinju biznis (započinjanje)
        // NAPOMENA: Za DOO više se NE traži "Dokaz o broju poslovnog žiro računa društva"
        elseif ($applicantType === 'doo' && $businessStage === 'započinjanje') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'predracuni_nabavka',
            ];
            if (!$isRegistered) {
                $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'statut', 'karton_potpisa']));
            }
        }
        // Društva (DOO) koja planiraju razvoj poslovanja (razvoj)
        // NAPOMENA: Za DOO više se NE traži "Dokaz o broju poslovnog žiro računa društva"
        elseif ($applicantType === 'doo' && $businessStage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'godisnji_racuni',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'predracuni_nabavka',
            ];
        }
        // Ostalo (druga društva) - isti dokumenti kao DOO
        // NAPOMENA: I ovdje se NE traži "Dokaz o broju poslovnog žiro računa društva"
        elseif ($applicantType === 'ostalo' && $businessStage === 'započinjanje') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'predracuni_nabavka',
            ];
            if (!$isRegistered) {
                $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'statut', 'karton_potpisa']));
            }
        } elseif ($applicantType === 'ostalo' && $businessStage === 'razvoj') {
            $documents = [
                'licna_karta',
                'crps_resenje',
                'pib_resenje',
                'pdv_resenje',
                'statut',
                'karton_potpisa',
                'godisnji_racuni',
                'potvrda_neosudjivanost',
                'uvjerenje_opstina_porezi',
                'uvjerenje_opstina_nepokretnost',
                'potvrda_upc_porezi',
                'ioppd_obrazac',
                'predracuni_nabavka',
            ];
        }
        // Fizičko lice (rezident) - prijava kao Preduzetnica koja započinje biznis - ista lista kao preduzetnica
        elseif ($applicantType === 'fizicko_lice' && $businessStage) {
            if ($businessStage === 'započinjanje') {
                $documents = [
                    'licna_karta',
                    'crps_resenje',
                    'pib_resenje',
                    'pdv_resenje',
                    'potvrda_neosudjivanost',
                    'uvjerenje_opstina_porezi',
                    'uvjerenje_opstina_nepokretnost',
                    'dokaz_ziro_racun',
                    'predracuni_nabavka',
                ];
                if (!$isRegistered) {
                    $documents = array_values(array_diff($documents, ['crps_resenje', 'pib_resenje', 'pdv_resenje', 'dokaz_ziro_racun']));
                }
            } elseif ($businessStage === 'razvoj') {
                $documents = [
                    'licna_karta',
                    'crps_resenje',
                    'pib_resenje',
                    'pdv_resenje',
                    'potvrda_neosudjivanost',
                    'uvjerenje_opstina_porezi',
                    'uvjerenje_opstina_nepokretnost',
                    'potvrda_upc_porezi',
                    'ioppd_obrazac',
                ];
            }
        }

        $documents = self::insertZavodNezaposleniDocument($documents, $applicantType, $businessStage);

        return array_values($documents);
    }

    /**
     * Tekst podataka iz obrasca 1a/1b za e-mail spiska kandidata (jedna prijava).
     * JMB/JMBG se namjerno ne uključuje: ostaje na Obrascu i Platformi.
     */
    public function getObrazacTextForEmail(): string
    {
        $labels = [
            'applicant_type' => 'Tip podnosioca',
            'business_plan_name' => 'Naziv biznis plana',
            'business_stage' => 'Faza (započinjanje/razvoj)',
            'business_area' => 'Područje djelatnosti',
            'founder_name' => 'Ime i prezime osnivačice/osnivačica',
            'director_name' => 'Ime i prezime izvršne direktorice',
            'company_seat' => 'Sjedište',
            'physical_person_name' => 'Ime i prezime (fizičko lice)',
            'physical_person_phone' => 'Telefon (fizičko lice)',
            'physical_person_email' => 'E-mail (fizičko lice)',
            'physical_person_address' => 'Adresa (fizičko lice)',
            'preduzetnik_name' => 'Ime i prezime (preduzetnica)',
            'preduzetnik_phone' => 'Telefon (preduzetnica)',
            'preduzetnik_email' => 'E-mail (preduzetnica)',
            'preduzetnik_address' => 'Adresa (preduzetnica)',
            'doo_name' => 'Ime i prezime podnositeljke prijave',
            'doo_phone' => 'Telefon (1b)',
            'doo_email' => 'E-mail (1b)',
            'doo_address' => 'Adresa (1b)',
            'requested_amount' => 'Traženi iznos (€)',
            'total_budget_needed' => 'Potrebna sredstva (€)',
            'bank_account' => 'Žiro račun',
            'vat_number' => 'PDV broj',
            'pib' => 'PIB',
            'crps_number' => 'CRPS broj',
            'website' => 'Web stranica',
            'registration_form' => 'Oblik registracije',
        ];
        $applicantTypeLabels = [
            'fizicko_lice' => 'Fizičko lice (nema registrovanu djelatnost)',
            'preduzetnica' => 'Preduzetnica',
            'doo' => 'DOO',
            'ostalo' => 'Ostalo',
        ];
        $stageLabels = ['započinjanje' => 'Započinjanje', 'razvoj' => 'Razvoj'];

        $lines = [];
        foreach ($labels as $key => $label) {
            $value = $this->getAttribute($key);
            if ($value === null || $value === '') {
                continue;
            }
            if ($key === 'applicant_type') {
                $value = $applicantTypeLabels[$value] ?? $value;
            }
            if ($key === 'business_stage') {
                $value = $stageLabels[$value] ?? $value;
            }
            if (in_array($key, ['requested_amount', 'total_budget_needed']) && is_numeric($value)) {
                $value = number_format((float) $value, 2, ',', '.');
            }
            $lines[] = $label . ': ' . $value;
        }
        return implode("\n", $lines);
    }
}