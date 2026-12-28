<?php

namespace Tests\Feature\Identity;

use App\Enums\PaymentAvailabilityOutcome;
use App\Identity\CanonicalIdentityReader;
use App\Identity\CanonicalIdentityWriter;
use App\Identity\CanonicalIdentityWriteException;
use App\Identity\Runtime\CurrentIdentityResolver;
use App\Identity\Runtime\DerivedUserTypeMirror;
use App\Models\Application;
use App\Models\CanonicalApplicantForm;
use App\Models\Competition;
use App\Models\LegalEntityIdentity;
use App\Models\PaymentType;
use App\Models\PaymentTypeAvailability;
use App\Models\Role;
use App\Models\User;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Services\Payments\EpCanonicalCatalog;
use App\Services\Payments\PaymentAvailabilityEvaluation;
use App\Services\Payments\PaymentAvailabilityFacts;
use App\Support\CanonicalLegalForm;
use App\Support\CompetitionApplicantType;
use App\Support\KnApplicationClassification;
use App\Support\UserType;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\Support\MakesCanonicalUsers;
use Tests\Support\MakesIdentitySnapshots;
use Tests\TestCase;

class PrivateInstitutionRegistrationTest extends TestCase
{
    use MakesCanonicalUsers;
    use MakesIdentitySnapshots;
    use RefreshDatabase;

    private const MIGRATION_PATH = 'database/migrations/2026_12_04_090000_add_private_institution_to_users_user_type_enum.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        config([
            'identity.canonical_read' => true,
            'identity.canonical_write' => true,
            'identity.identity_write_freeze' => false,
        ]);
    }

    public function test_private_institution_is_offered_immediately_after_limited_partnership(): void
    {
        $html = $this->get('/register')->assertOk()->getContent();
        $partnership = strpos($html, 'value="'.UserType::LIMITED_PARTNERSHIP.'"');
        $institution = strpos($html, 'value="'.UserType::PRIVATE_INSTITUTION.'"');
        $association = strpos($html, 'value="'.UserType::NGO_ASSOCIATION.'"');

        $this->assertNotFalse($partnership);
        $this->assertNotFalse($institution);
        $this->assertNotFalse($association);
        $this->assertLessThan($institution, $partnership);
        $this->assertLessThan($association, $institution);
        $this->assertStringContainsString('PU — Privatna ustanova', $html);
    }

    public function test_private_institution_registers_with_original_crps_and_canonical_identity(): void
    {
        $user = $this->registerInstitution('8 - 0000001 / 12');
        $identity = (new CanonicalIdentityReader)->forUser($user);
        $view = app(CurrentIdentityResolver::class)->viewFor($user);

        $this->assertSame(UserType::PRIVATE_INSTITUTION, $user->user_type);
        $this->assertSame(UserType::PRIVATE_INSTITUTION, $view->userType);
        $this->assertSame(LegalEntityIdentity::FORM_PRIVATE_INSTITUTION, $identity->legalEntity->legalForm);
        $this->assertSame('Ustanova Primjer', $identity->legalEntity->legalName);
        $this->assertSame('Marko', $identity->legalEntity->authorizedPerson->firstName);
        $this->assertSame('Marković', $identity->legalEntity->authorizedPerson->lastName);
        $this->assertSame($this->validPib(81), $identity->legalEntity->pib);
        $this->assertSame('8 - 0000001 / 12', $identity->legalEntity->crpsNumber);
    }

    public function test_private_institution_requires_pib_and_crps_prefix_eight(): void
    {
        $this->post('/register', $this->institutionPayload('pu.missing-pib@example.test', [
            'pib' => null,
        ]))->assertSessionHasErrors('pib');

        $this->post('/register', $this->institutionPayload('pu.missing-crps@example.test', [
            'crps_number' => null,
        ]))->assertSessionHasErrors('crps_number');

        $this->post('/register', $this->institutionPayload('pu.wrong-prefix@example.test', [
            'crps_number' => $this->validCrps(5, 8),
        ]))->assertSessionHasErrors([
            'crps_number' => 'CRPS registracioni broj ne odgovara izabranom pravnom obliku.',
        ]);

        $this->assertDatabaseMissing('users', ['email' => 'pu.missing-pib@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'pu.wrong-prefix@example.test']);
    }

    public function test_profile_dashboard_and_admin_show_the_institution_without_changing_its_legal_form(): void
    {
        $user = $this->registerInstitution('8-0000001');
        $user->forceFill(['email_verified_at' => now()])->save();

        $profile = $this->actingAs($user)->get(route('profile.edit'))->assertOk();
        $profile->assertSee('PU — Privatna ustanova', false);
        $profile->assertSee('Puni naziv pravnog lica', false);
        $profile->assertSee('Ime ovlašćenog lica', false);
        $profile->assertSee('Prezime ovlašćenog lica', false);
        $profile->assertSee('value="8-0000001"', false);
        $profile->assertDontSee('value="'.UserType::LIMITED_LIABILITY_COMPANY.'"', false);

        $dashboard = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $dashboard->assertSee('PU — Privatna ustanova', false);
        $dashboard->assertSee('Puni naziv pravnog lica', false);
        $dashboard->assertSee('Ustanova Primjer', false);
        $dashboard->assertSee('Marko Marković', false);
        $dashboard->assertSee($this->validPib(81), false);
        $dashboard->assertSee('8-0000001', false);

        $admin = $this->makeKorisnik([
            'role_id' => Role::where('name', 'admin')->firstOrFail()->id,
            'email' => 'pu.admin@example.test',
        ]);
        $adminPage = $this->actingAs($admin)->get(route('admin.users.show', $user))->assertOk();
        $adminPage->assertSee('PU — Privatna ustanova', false);
        $adminPage->assertSee('Puni naziv pravnog lica', false);
        $adminPage->assertSee('Ime i prezime ovlašćenog lica', false);
        $adminPage->assertSee('Ustanova Primjer', false);
        $adminPage->assertSee('Marko Marković', false);
        $adminPage->assertSee($this->validPib(81), false);
        $adminPage->assertSee('8-0000001', false);

        $application = $this->submittedApplication($user, '8-0000001');
        $this->actingAs($user)
            ->put(route('profile.update'), $this->profilePayload($user, [
                'first_name' => 'Jovan',
                'company_name' => 'Ustanova Izmijenjena',
                'address' => 'Njegoševa 12',
                'city' => 'Kotor',
                'crps_number' => '8 - 0000002 / 3',
            ]))
            ->assertSessionHasNoErrors();

        $saved = (new CanonicalIdentityReader)->forUser($user->fresh());
        $view = app(CurrentIdentityResolver::class)->viewFor($user->fresh());
        $this->assertSame(LegalEntityIdentity::FORM_PRIVATE_INSTITUTION, $saved->legalEntity->legalForm);
        $this->assertSame(UserType::PRIVATE_INSTITUTION, $view->userType);
        $this->assertSame('Jovan', $saved->legalEntity->authorizedPerson->firstName);
        $this->assertSame('Ustanova Izmijenjena', $saved->legalEntity->legalName);
        $this->assertSame('8 - 0000002 / 3', $saved->legalEntity->crpsNumber);
        $this->assertSame('8-0000001', $application->fresh()->crps_number);
        $this->assertSame('submitted', $application->fresh()->status);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), $this->profilePayload($user, [
                'user_type' => UserType::LIMITED_LIABILITY_COMPANY,
            ]))
            ->assertSessionHasErrors('user_type');
        $this->assertSame(
            LegalEntityIdentity::FORM_PRIVATE_INSTITUTION,
            (new CanonicalIdentityReader)->forUser($user->fresh())->legalEntity->legalForm
        );

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), $this->profilePayload($user, [
                'crps_number' => '5-0000001',
            ]))
            ->assertSessionHasErrors([
                'crps_number' => 'CRPS registracioni broj ne odgovara izabranom pravnom obliku.',
            ]);
        $this->assertSame('8 - 0000002 / 3', (new CanonicalIdentityReader)->forUser($user->fresh())->legalEntity->crpsNumber);
    }

    public function test_direct_canonical_write_rejects_a_private_institution_without_prefix_eight(): void
    {
        $user = $this->makeKorisnik([
            'user_type' => UserType::PRIVATE_INSTITUTION,
            'residential_status' => null,
            'jmb' => null,
            'email' => 'pu.writer@example.test',
        ]);

        try {
            (new CanonicalIdentityWriter)->createForUser($user, $this->institutionSnapshot($user, '50000001'));
            $this->fail('CRPS prefix 5 was accepted for a private institution.');
        } catch (CanonicalIdentityWriteException $e) {
            $this->assertSame('Invalid CRPS number.', $e->getMessage());
        }

        try {
            (new CanonicalIdentityWriter)->createForUser($user, $this->institutionSnapshot($user, ''));
            $this->fail('A private institution without CRPS was accepted.');
        } catch (CanonicalIdentityWriteException $e) {
            $this->assertSame('Invalid CRPS number.', $e->getMessage());
        }

        $company = $this->makeKorisnik([
            'user_type' => UserType::LIMITED_LIABILITY_COMPANY,
            'residential_status' => null,
            'jmb' => null,
            'email' => 'doo.writer@example.test',
        ]);
        try {
            (new CanonicalIdentityWriter)->createForUser($company, $this->plSnapshot($company, [
                'jmb' => $this->validJmb(82),
            ], [
                'pib' => $this->validPib(82),
                'crpsNumber' => '100000001',
            ]));
            $this->fail('An unmarked writer accepted CRPS prefix 10.');
        } catch (CanonicalIdentityWriteException $e) {
            $this->assertSame('Invalid CRPS number.', $e->getMessage());
        }

        (new CanonicalIdentityWriter)->createForUser($user, $this->institutionSnapshot($user, '8 - 0000001'));
        (new DerivedUserTypeMirror)->sync($user->fresh(), (new CanonicalIdentityReader)->forUser($user->fresh()));

        $saved = (new CanonicalIdentityReader)->forUser($user->fresh());
        $view = app(CurrentIdentityResolver::class)->viewFor($user->fresh());
        $this->assertSame(LegalEntityIdentity::FORM_PRIVATE_INSTITUTION, $saved->legalEntity->legalForm);
        $this->assertSame('8 - 0000001', $saved->legalEntity->crpsNumber);
        $this->assertSame(UserType::PRIVATE_INSTITUTION, $view->userType);
    }

    public function test_private_institution_can_start_women_youth_mmsp_and_company_payments(): void
    {
        $user = $this->registerInstitution('80000001');
        $user->forceFill(['email_verified_at' => now()])->save();

        $women = $this->openCompetition(CompetitionProfileResolver::TYPE_WOMEN);
        $youth = $this->openCompetition(CompetitionProfileResolver::TYPE_YOUTH);
        $mmsp = $this->openCompetition(CompetitionProfileResolver::TYPE_CANONICAL);

        $this->assertSame(
            KnApplicationClassification::FORM_OSTALO,
            KnApplicationClassification::fromUserType(UserType::PRIVATE_INSTITUTION, CompetitionProfileResolver::TYPE_WOMEN)->lockedApplicantType
        );
        $this->assertSame('ostalo', CompetitionApplicantType::fromUserType(UserType::PRIVATE_INSTITUTION));

        $womenPage = $this->actingAs($user)->get(route('competitions.show', $women))->assertOk();
        $womenPage->assertSee('Obrazac 1b', false);
        $womenPage->assertSee('Prijavi se na konkurs', false);
        $womenDraft = $this->storeDraft($user, $women, 'ŽP plan');
        $this->assertSame(KnApplicationClassification::FORM_OSTALO, $womenDraft->applicant_type);
        $this->assertNull($womenDraft->company_legal_form);
        $this->assertSame(UserType::PRIVATE_INSTITUTION, $womenDraft->registration_form);
        $this->assertSame('Obrazac 1b', KnApplicationClassification::applicationFormDisplayName($womenDraft->applicant_type, 'zensko'));

        $youthPage = $this->actingAs($user)->get(route('competitions.show', $youth))->assertOk();
        $youthPage->assertSee('Prijavi se na konkurs', false);
        $youthPage->assertDontSee('Vaš identitet nije podržan za ovaj konkurs.', false);
        $youthDraft = $this->storeDraft($user, $youth, 'PM plan');
        $this->assertSame(KnApplicationClassification::FORM_PRIVREDNO_DRUSTVO, $youthDraft->applicant_type);
        $this->assertNull($youthDraft->company_legal_form);
        $this->assertSame(UserType::PRIVATE_INSTITUTION, $youthDraft->registration_form);
        $this->assertSame('Obrazac M1b', KnApplicationClassification::applicationFormDisplayName($youthDraft->applicant_type, 'omladinsko'));
        $this->assertSame(\App\Support\PrivateInstitutionDisplay::LEGAL_FORM, \App\Support\PmCommissionApplicantPresentation::categoryLabel($youthDraft));

        $mmspPage = $this->actingAs($user)->get(route('competitions.show', $mmsp))->assertOk();
        $mmspPage->assertSee(\App\Support\PrivateInstitutionDisplay::MMSP_FORM_HEADING, false);
        $this->actingAs($user)
            ->post(route('applications.canonical.start', $mmsp))
            ->assertRedirect();
        $mmspApplication = Application::query()->where('user_id', $user->id)->where('competition_id', $mmsp->id)->firstOrFail();
        $form = CanonicalApplicantForm::query()->where('application_id', $mmspApplication->id)->firstOrFail();
        $this->assertSame(CanonicalLegalForm::USTANOVA, $form->legal_form);
        $this->assertSame('P1b', $form->formCode());
        $this->assertSame(KnApplicationClassification::FORM_OSTALO, $mmspApplication->applicant_type);
        $this->assertSame('Ustanova Primjer', $form->company_name);
        $p1 = $this->actingAs($user)->get(route('applications.canonical-p1.edit', $mmspApplication))->assertOk();
        $p1->assertSee(\App\Support\PrivateInstitutionDisplay::MMSP_FORM_HEADING, false);
        $p1->assertDontSee('Privredno društvo (DOO)', false);
        $p1->assertSee('Ustanova Primjer', false);
        $review = $this->actingAs($user)->get(route('applications.show', $mmspApplication))->assertOk();
        $review->assertSee(\App\Support\PrivateInstitutionDisplay::LEGAL_FORM, false);
        $review->assertDontSee('Privredno društvo', false);

        $identity = (new CanonicalIdentityReader)->forUser($user->fresh());
        $this->assertSame(LegalEntityIdentity::FORM_PRIVATE_INSTITUTION, $identity->legalEntity->legalForm);

        $companyFee = PaymentType::factory()->create(['is_active' => true]);
        PaymentTypeAvailability::query()->create([
            'payment_type_id' => $companyFee->id,
            'user_type' => UserType::LIMITED_LIABILITY_COMPANY,
            'residential_status' => null,
            'is_active' => true,
        ]);
        PaymentTypeAvailability::query()->create([
            'payment_type_id' => $companyFee->id,
            'user_type' => UserType::PRIVATE_INSTITUTION,
            'residential_status' => null,
            'is_active' => true,
        ]);
        $companyFee->load('availabilities');
        $facts = PaymentAvailabilityFacts::fromUser($user->fresh());
        $this->assertSame(
            PaymentAvailabilityOutcome::Available,
            PaymentAvailabilityEvaluation::evaluateType($facts, $companyFee)
        );

        $naturalFee = PaymentType::factory()->create(['is_active' => true]);
        PaymentTypeAvailability::query()->create([
            'payment_type_id' => $naturalFee->id,
            'user_type' => UserType::PHYSICAL_PERSON,
            'residential_status' => 'resident',
            'is_active' => true,
        ]);
        $naturalFee->load('availabilities');
        $this->assertSame(
            PaymentAvailabilityOutcome::NotAvailable,
            PaymentAvailabilityEvaluation::evaluateType($facts, $naturalFee)
        );

        foreach ([EpCanonicalCatalog::SET_BIZ6, EpCanonicalCatalog::SET_LEGAL6] as $set) {
            $this->assertContains(
                UserType::PRIVATE_INSTITUTION,
                array_column(EpCanonicalCatalog::availabilityRows($set), 'user_type')
            );
        }
    }

    public function test_legacy_institution_users_and_their_classification_stay_unchanged(): void
    {
        $legacy = $this->makeKorisnik([
            'user_type' => UserType::LEGACY_INSTITUTION_BUNDLE,
            'email' => 'legacy.ustanova@example.test',
            'company_name' => 'Stara ustanova',
            'residential_status' => null,
            'jmb' => null,
        ]);

        $classification = KnApplicationClassification::fromUserType(UserType::LEGACY_INSTITUTION_BUNDLE, CompetitionProfileResolver::TYPE_WOMEN);
        $this->assertSame(KnApplicationClassification::FORM_OSTALO, $classification->lockedApplicantType);
        $this->assertSame('ostalo', CompetitionApplicantType::fromUserType(UserType::LEGACY_INSTITUTION_BUNDLE));
        $this->assertSame(UserType::LEGACY_INSTITUTION_BUNDLE, $legacy->fresh()->user_type);
        $this->assertSame(0, LegalEntityIdentity::query()->where('legal_form', LegalEntityIdentity::FORM_PRIVATE_INSTITUTION)->count());
        $this->assertNotContains(UserType::PRIVATE_INSTITUTION, UserType::allowedProfileWriteValues(UserType::LIMITED_LIABILITY_COMPANY));
        $this->assertSame([UserType::PRIVATE_INSTITUTION], UserType::allowedProfileWriteValues(UserType::PRIVATE_INSTITUTION));
    }

    public function test_enum_rollback_refuses_to_convert_existing_private_institution_rows(): void
    {
        $column = DB::selectOne(
            'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['users', 'user_type']
        );
        $this->assertStringContainsString('Privatna ustanova', (string) $column->COLUMN_TYPE);
        $this->assertStringContainsString('Ustanova (državne i privatne)', (string) $column->COLUMN_TYPE);

        DB::table('users')->insert([
            'name' => 'PU Rollback',
            'email' => 'pu.rollback@example.test',
            'password' => Hash::make('password'),
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'user_type' => UserType::PRIVATE_INSTITUTION,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require base_path(self::MIGRATION_PATH);

        try {
            $migration->down();
            $this->fail('Rollback converted or removed a private institution account.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Privatna ustanova', $e->getMessage());
        }

        $this->assertSame(
            UserType::PRIVATE_INSTITUTION,
            DB::table('users')->where('email', 'pu.rollback@example.test')->value('user_type')
        );
    }

    private function registerInstitution(string $crps): User
    {
        $email = 'pu.'.md5($crps).'@example.test';
        $this->post('/register', $this->institutionPayload($email, [
            'crps_number' => $crps,
        ]))->assertRedirect(route('verification.notice', absolute: false));

        return User::query()->where('email', $email)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function institutionPayload(string $email, array $overrides = []): array
    {
        return $this->registrationHttpPayload($email, array_merge([
            'user_type' => UserType::REGISTRATION_GROUP_LEGAL_ENTITY,
            'business_type' => UserType::PRIVATE_INSTITUTION,
            'first_name' => null,
            'last_name' => null,
            'residential_status' => null,
            'jmb' => null,
            'legal_name' => 'Ustanova Primjer',
            'pib' => $this->validPib(81),
            'crps_number' => '80000001',
            'authorized_first_name' => 'Marko',
            'authorized_last_name' => 'Marković',
            'authorized_id_document_type' => 'jmb',
            'authorized_jmb' => $this->validJmb(81),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profilePayload(User $user, array $overrides = []): array
    {
        $identity = app(CurrentIdentityResolver::class)->viewFor($user);

        return array_merge([
            'first_name' => $identity->firstName,
            'last_name' => $identity->lastName,
            'email' => $user->email,
            'phone' => $identity->phone,
            'address' => 'Njegoševa 12',
            'city' => 'Kotor',
            'user_type' => UserType::PRIVATE_INSTITUTION,
            'company_name' => $identity->companyName,
            'pib' => $identity->pib,
        ], $overrides);
    }

    private function institutionSnapshot(User $user, string $crps): \App\Identity\IdentitySnapshot
    {
        return $this->plSnapshot($user, [
            'jmb' => $this->validJmb(81),
        ], [
            'legalForm' => LegalEntityIdentity::FORM_PRIVATE_INSTITUTION,
            'legalName' => 'Ustanova Primjer',
            'pib' => $this->validPib(81),
            'crpsNumber' => $crps,
            'city' => 'Kotor',
            'streetAndNumber' => 'Njegoševa 12',
        ]);
    }

    private function openCompetition(string $type): Competition
    {
        return Competition::create([
            'title' => 'PU '.$type.' '.uniqid(),
            'description' => 'Test',
            'type' => $type,
            'status' => 'published',
            'year' => (int) now()->format('Y'),
            'budget' => 10000,
            'deadline_days' => 20,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'published_at' => now()->subDay(),
        ]);
    }

    private function storeDraft(User $user, Competition $competition, string $planName): Application
    {
        $response = $this->actingAs($user)->post(route('applications.start', $competition), [
            'business_stage' => 'započinjanje',
        ]);
        $response->assertRedirect();
        $query = [];
        parse_str((string) parse_url((string) $response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('start_token', $query);

        $html = $this->actingAs($user)
            ->get(route('applications.create', ['competition' => $competition, 'start_token' => $query['start_token']]))
            ->assertOk()
            ->getContent();
        $expectedForm = $competition->type === CompetitionProfileResolver::TYPE_YOUTH ? 'Obrazac M1b' : 'Obrazac 1b';
        $this->assertMatchesRegularExpression(
            '/id="obrazacLabelHeader">'.preg_quote($expectedForm, '/').'</',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/id="obrazacRegistracijaHeader">'.preg_quote(\App\Support\PrivateInstitutionDisplay::REGISTRATION_HEADING, '/').'</',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="obrazacRegistracijaHeader">\(za oblik registracije DOO\)</',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="obrazacLabelHeader">Obrazac 1b – privredno društvo</',
            $html
        );
        $this->assertStringContainsString(\App\Support\PrivateInstitutionDisplay::LEGAL_FORM, $html);

        $this->actingAs($user)
            ->post(route('applications.store', $competition), [
                'save_as_draft' => '1',
                'start_context_token' => $query['start_token'],
                'business_plan_name' => $planName,
                'business_area' => 'Usluge',
                'crps_number' => '80000001',
                'pib' => $this->validPib(81),
            ])
            ->assertSessionHasNoErrors();

        return Application::query()
            ->where('user_id', $user->id)
            ->where('competition_id', $competition->id)
            ->firstOrFail();
    }

    private function submittedApplication(User $user, string $crps): Application
    {
        return Application::create([
            'competition_id' => $this->openCompetition(CompetitionProfileResolver::TYPE_WOMEN)->id,
            'user_id' => $user->id,
            'applicant_type' => 'ostalo',
            'business_stage' => 'razvoj',
            'business_plan_name' => 'Sačuvana prijava',
            'is_registered' => true,
            'crps_number' => $crps,
            'pib' => $this->validPib(81),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }
};
