<?php

namespace Tests\Feature\Identity;

use App\Identity\CanonicalIdentityReader;
use App\Identity\CanonicalIdentityWriter;
use App\Identity\Runtime\CurrentIdentityResolver;
use App\Identity\Runtime\DerivedUserTypeMirror;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use App\Models\Application;
use App\Models\Competition;
use App\Models\LegalEntityIdentity;
use App\Models\PhysicalPersonIdentity;
use App\Models\User;
use App\Support\UserType;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\Support\MakesCanonicalUsers;
use Tests\Support\MakesIdentitySnapshots;
use Tests\TestCase;

class CrpsRegistrationNumberInputTest extends TestCase
{
    use MakesCanonicalUsers;
    use MakesIdentitySnapshots;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        config([
            'identity.canonical_read' => true,
            'identity.canonical_write' => true,
            'identity.identity_write_freeze' => false,
        ]);
    }

    public function test_registration_field_accepts_thirty_characters_without_stripping_crps(): void
    {
        $html = $this->get('/register')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/id="crps_number"[^>]*maxlength="30"/', $html);
        $this->assertStringContainsString(CrpsRegistrationNumberNormalizer::INPUT_HINT, $html);
        $this->assertStringContainsString("['jmb', 'authorized_jmb', 'representative_jmb', 'pib']", $html);
        $this->assertStringNotContainsString("'pib', 'crps_number'", $html);
        $this->assertMatchesRegularExpression('/id="pib"[^>]*maxlength="8"/', $html);
        $this->assertMatchesRegularExpression('/id="jmb"[^>]*maxlength="13"/', $html);
    }

    public function test_registration_stores_formatted_crps_for_every_collected_legal_form(): void
    {
        $cases = [
            'entrepreneur' => [$this->entrepreneurPayload('ent.format@example.test', [
                'crps_number' => '1 - 0006453 / 006',
            ]), '10006453'],
            'od' => [$this->legalPayload(UserType::GENERAL_PARTNERSHIP, 'od.format@example.test', 2, [
                'crps_number' => '2-0006453',
            ]), '20006453'],
            'kd' => [$this->legalPayload(UserType::LIMITED_PARTNERSHIP, 'kd.format@example.test', 3, [
                'crps_number' => '3 - 0006453',
            ]), '30006453'],
            'ad' => [$this->legalPayload(UserType::JOINT_STOCK_COMPANY, 'ad.format@example.test', 4, [
                'crps_number' => '4-0006453/006',
            ]), '40006453'],
            'doo' => [$this->legalPayload(UserType::LIMITED_LIABILITY_COMPANY, 'doo.format@example.test', 5, [
                'crps_number' => '5 - 0006453 / 006',
            ]), '50006453'],
            'dspd' => [$this->dspdPayload('dspd.format@example.test', [
                'crps_number' => '6-0006453/006',
            ]), '60006453'],
        ];

        foreach ($cases as [$payload, $expected]) {
            $this->post('/register', $payload)->assertSessionHasNoErrors()->assertRedirect();
            $user = User::query()->where('email', $payload['email'])->firstOrFail();
            $this->assertSame($expected, $this->storedCrps($user));
            Auth::logout();
        }
    }

    public function test_registration_rejects_wrong_mark_bad_length_and_illegal_characters(): void
    {
        $this->post('/register', $this->entrepreneurPayload('ent.mark@example.test', [
            'crps_number' => '5-0006453',
        ]))->assertSessionHasErrors([
            'crps_number' => 'CRPS registracioni broj ne odgovara preduzetniku.',
        ]);

        $this->post('/register', $this->entrepreneurPayload('ent.short@example.test', [
            'crps_number' => '1-000645',
            'pib' => $this->validPib(511),
            'jmb' => $this->validJmb(511),
        ]))->assertSessionHasErrors([
            'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH,
        ]);

        $this->post('/register', $this->entrepreneurPayload('ent.long@example.test', [
            'crps_number' => '100064531',
            'pib' => $this->validPib(512),
            'jmb' => $this->validJmb(512),
        ]))->assertSessionHasErrors([
            'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH,
        ]);

        $this->post('/register', $this->entrepreneurPayload('ent.letters@example.test', [
            'crps_number' => '1-0006453A',
            'pib' => $this->validPib(513),
            'jmb' => $this->validJmb(513),
        ]))->assertSessionHasErrors([
            'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_CHARACTERS,
        ]);

        $this->post('/register', $this->legalPayload(UserType::LIMITED_LIABILITY_COMPANY, 'doo.zero@example.test', 9, [
            'crps_number' => '5-0000000',
        ]))->assertSessionHasErrors([
            'crps_number' => 'CRPS registracioni broj nije ispravan.',
        ]);

        $this->assertSame(0, User::query()->count());
    }

    public function test_categories_that_do_not_collect_crps_stay_optional(): void
    {
        $this->post('/register', $this->registrationHttpPayload('fl.plain@example.test', [
            'jmb' => $this->validJmb(601),
            'crps_number' => '5-0006453ABC',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $physical = User::query()->where('email', 'fl.plain@example.test')->firstOrFail();
        $this->assertNull($this->storedCrps($physical));
        Auth::logout();

        $this->post('/register', $this->legalPayload(UserType::NGO_ASSOCIATION, 'nvo.plain@example.test', 7, [
            'crps_number' => null,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $ngo = User::query()->where('email', 'nvo.plain@example.test')->firstOrFail();
        $this->assertNull($this->storedCrps($ngo));
        $this->assertSame($this->validPib(607), (new CanonicalIdentityReader)->forUser($ngo)->legalEntity->pib);
    }

    public function test_identity_completion_accepts_a_pasted_decision_number(): void
    {
        $doo = $this->makeKorisnik([
            'user_type' => UserType::LIMITED_LIABILITY_COMPANY,
            'company_name' => 'Primjer DOO',
            'pib' => '12345672',
            'first_name' => 'Nosioc',
            'last_name' => 'Naloga',
            'jmb' => null,
        ]);

        $page = $this->actingAs($doo)->get(route('identity.completion.create'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="crps_number"[^>]*maxlength="30"/', $page);
        $this->assertStringContainsString(CrpsRegistrationNumberNormalizer::INPUT_HINT, $page);
        $this->assertMatchesRegularExpression('/id="pib"[^>]*maxlength="8"/', $page);

        $this->actingAs($doo)
            ->post(route('identity.completion.store'), [
                'legal_name' => 'Novi Naziv DOO',
                'pib' => '12345672',
                'crps_number' => '5 - 0006453 / 006',
                'street_and_number' => 'Slobode 1',
                'city' => 'Budva',
                'phone_calling_code' => '+381',
                'phone_national' => '64123456',
                'authorized_first_name' => 'Marko',
                'authorized_last_name' => 'Marković',
                'authorized_id_document_type' => 'jmb',
                'authorized_jmb' => '0000000000000',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('50006453', LegalEntityIdentity::query()->firstOrFail()->crps_number);
        $this->assertSame('12345672', LegalEntityIdentity::query()->firstOrFail()->pib);

        $entrepreneur = $this->makeKorisnik([
            'email' => 'completion.ent@example.test',
            'user_type' => UserType::ENTREPRENEUR,
            'company_name' => 'Radnja Ana',
            'pib' => $this->validPib(71),
            'jmb' => $this->validJmb(71),
        ]);

        $this->actingAs($entrepreneur)
            ->post(route('identity.completion.store'), [
                'first_name' => 'Ana',
                'last_name' => 'Anić',
                'residential_status' => 'resident',
                'jmb' => $this->validJmb(71),
                'entrepreneur_business_name' => 'Radnja Ana',
                'pib' => $this->validPib(71),
                'crps_number' => '1-0006453/006',
                'street_and_number' => 'Obala 4',
                'city' => 'Bar',
                'phone_calling_code' => '+382',
                'phone_national' => '67111001',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('10006453', PhysicalPersonIdentity::query()->firstOrFail()->crps_number);
    }

    public function test_profile_edit_stores_formatted_crps_without_changing_submitted_applications(): void
    {
        $entrepreneur = $this->seedEntrepreneur(81);
        $profile = $this->actingAs($entrepreneur)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="crps_number"[^>]*maxlength="30"/', $profile);
        $this->assertStringContainsString(CrpsRegistrationNumberNormalizer::INPUT_HINT, $profile);
        $this->assertMatchesRegularExpression('/id="entrepreneur_pib"[^>]*maxlength="8"/', $profile);

        $submitted = [];
        foreach (['zensko' => '50000011', 'omladinsko' => '50000022', 'preduzetnici_mikro_mala_i_srednja_preduzeca' => '50000033'] as $type => $crps) {
            $submitted[$type] = $this->submittedApplication($entrepreneur, $type, $crps);
        }

        $this->actingAs($entrepreneur)
            ->put(route('profile.update'), $this->entrepreneurProfilePayload($entrepreneur, [
                'crps_number' => '1 - 0006453 / 006',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertSame('10006453', $this->storedCrps($entrepreneur->fresh()));
        $this->assertSame($this->validPib(81), $this->physicalPerson($entrepreneur)->pib);
        foreach ($submitted as $type => $application) {
            $this->assertSame($application->crps_number, $application->fresh()->crps_number, $type);
            $this->assertSame('submitted', $application->fresh()->status);
        }

        $doo = $this->domesticCompany(UserType::LIMITED_LIABILITY_COMPANY, LegalEntityIdentity::FORM_DOO, 5, 82);
        $other = $this->domesticCompany(UserType::JOINT_STOCK_COMPANY, LegalEntityIdentity::FORM_AD, 4, 83);
        $dooPage = $this->actingAs($doo)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="authorized_entity_crps"[^>]*maxlength="30"/', $dooPage);
        $this->assertStringContainsString('name="crps_number"', $dooPage);
        $this->assertStringNotContainsString('readonly', $this->crpsTag($dooPage, 'authorized_entity_crps'));

        $storedOther = $this->storedCrps($other);
        $this->actingAs($doo)
            ->put(route('profile.update'), $this->companyProfilePayload($doo, [
                'crps_number' => '5-0006453/006',
                'jmb' => $this->validJmb(82),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('50006453', $this->storedCrps($doo->fresh()));
        $this->assertSame($storedOther, $this->storedCrps($other->fresh()));
        $this->assertSame($this->validPib(82), (new CanonicalIdentityReader)->forUser($doo->fresh())->legalEntity->pib);
        $this->assertSame($this->validJmb(82), (new CanonicalIdentityReader)->forUser($doo->fresh())->legalEntity->authorizedPerson->jmb);
    }

    public function test_foreign_branch_can_register_crps_but_profile_has_no_separate_editor(): void
    {
        $this->post('/register', $this->dspdPayload('dspd.profile@example.test', [
            'crps_number' => '6 - 0006453 / 006',
        ]))->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'dspd.profile@example.test')->firstOrFail();
        $this->assertSame('60006453', $this->storedCrps($user));
        $user->forceFill(['email_verified_at' => now()])->save();

        $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertStringNotContainsString('name="crps_number"', $html);
    }

    private function storedCrps(User $user): ?string
    {
        $snapshot = (new CanonicalIdentityReader)->forUser($user);

        return $snapshot->physicalPerson?->crpsNumber
            ?? $snapshot->legalEntity?->crpsNumber
            ?? $snapshot->foreignBranch?->crpsNumber;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function entrepreneurPayload(string $email, array $overrides = []): array
    {
        return $this->registrationHttpPayload($email, array_merge([
            'registers_as_entrepreneur' => '1',
            'jmb' => $this->validJmb(410),
            'entrepreneur_business_name' => 'Radnja Test',
            'pib' => $this->validPib(410),
            'crps_number' => '10000001',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function legalPayload(string $businessType, string $email, int $seq, array $overrides = []): array
    {
        return $this->registrationHttpPayload($email, array_merge([
            'user_type' => UserType::REGISTRATION_GROUP_LEGAL_ENTITY,
            'business_type' => $businessType,
            'first_name' => null,
            'last_name' => null,
            'residential_status' => null,
            'jmb' => null,
            'legal_name' => 'Subjekt '.$email,
            'pib' => $this->validPib(600 + $seq),
            'crps_number' => null,
            'authorized_first_name' => 'Marko',
            'authorized_last_name' => 'Marković',
            'authorized_id_document_type' => 'jmb',
            'authorized_jmb' => $this->validJmb(600 + $seq),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function dspdPayload(string $email, array $overrides = []): array
    {
        return $this->registrationHttpPayload($email, array_merge([
            'user_type' => UserType::FOREIGN_BRANCH,
            'first_name' => null,
            'last_name' => null,
            'residential_status' => null,
            'jmb' => null,
            'foreign_company_name' => 'Foreign Co Ltd',
            'branch_name_in_montenegro' => 'Ogranak Kotor',
            'pib' => $this->validPib(430),
            'crps_number' => '60000001',
            'representative_first_name' => 'Jelena',
            'representative_last_name' => 'Jović',
            'representative_id_document_type' => 'jmb',
            'representative_jmb' => $this->validJmb(430),
        ], $overrides));
    }

    private function seedEntrepreneur(int $serial): User
    {
        $user = $this->makeKorisnik([
            'user_type' => UserType::ENTREPRENEUR,
            'jmb' => $this->validJmb($serial),
            'pib' => $this->validPib($serial),
            'company_name' => 'Radnja '.$serial,
        ]);
        $snapshot = $this->flSnapshot($user, [
            'mobilePhone' => $user->phone,
            'person' => [
                'firstName' => $user->first_name,
                'lastName' => $user->last_name,
                'streetAndNumber' => $user->address,
                'city' => $user->city,
                'jmb' => $user->jmb,
                'isEntrepreneur' => true,
                'entrepreneurBusinessName' => 'Radnja '.$serial,
                'pib' => $this->validPib($serial),
                'crpsNumber' => $this->validCrps(1, $serial),
            ],
        ]);
        (new CanonicalIdentityWriter)->createForUser($user, $snapshot);
        (new DerivedUserTypeMirror)->sync($user, $snapshot);

        return $user->refresh();
    }

    private function physicalPerson(User $user): PhysicalPersonIdentity
    {
        return PhysicalPersonIdentity::query()->whereHas(
            'platformIdentity',
            fn ($query) => $query->where('user_id', $user->id)
        )->firstOrFail();
    }

    private function domesticCompany(string $userType, string $legalForm, int $mark, int $serial): User
    {
        $user = $this->makeKorisnik([
            'user_type' => $userType,
            'residential_status' => null,
            'jmb' => null,
            'pib' => $this->validPib($serial),
            'company_name' => 'Društvo '.$serial,
            'name' => 'Društvo '.$serial,
            'first_name' => null,
            'last_name' => null,
        ]);
        $snapshot = $this->plSnapshot($user, [
            'jmb' => $this->validJmb($serial),
        ], [
            'legalForm' => $legalForm,
            'legalName' => 'Društvo '.$serial,
            'pib' => $this->validPib($serial),
            'crpsNumber' => $this->validCrps($mark, $serial),
            'city' => 'Kotor',
            'streetAndNumber' => 'Njegoševa 12',
        ]);
        (new CanonicalIdentityWriter)->createForUser($user, $snapshot);
        (new DerivedUserTypeMirror)->sync($user, $snapshot);

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function entrepreneurProfilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'city' => $user->city,
            'user_type' => UserType::PHYSICAL_PERSON,
            'registers_as_entrepreneur' => '1',
            'residential_status' => 'resident',
            'jmb' => $user->jmb,
            'entrepreneur_business_name' => 'Radnja izmjena',
            'pib' => $this->validPib(81),
            'crps_number' => $this->validCrps(1, 81),
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function companyProfilePayload(User $user, array $overrides = []): array
    {
        $identity = app(CurrentIdentityResolver::class)->viewFor($user);

        return array_merge([
            'first_name' => $identity->firstName,
            'last_name' => $identity->lastName,
            'email' => $user->email,
            'phone' => $identity->phone,
            'address' => $identity->address,
            'city' => $identity->city,
            'user_type' => $identity->userType,
            'company_name' => $identity->companyName,
            'pib' => $identity->pib,
        ], $overrides);
    }

    private function submittedApplication(User $user, string $type, string $crps): Application
    {
        $competition = Competition::create([
            'title' => 'CRPS '.$type,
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

        return Application::create([
            'competition_id' => $competition->id,
            'user_id' => $user->id,
            'applicant_type' => 'preduzetnik',
            'business_stage' => 'razvoj',
            'business_plan_name' => 'Podneseni plan '.$type,
            'is_registered' => true,
            'crps_number' => $crps,
            'pib' => $this->validPib(81),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }

    private function crpsTag(string $html, string $id): string
    {
        preg_match('/<input[^>]*id="'.preg_quote($id, '/').'"[^>]*>/', $html, $matches);

        return $matches[0] ?? '';
    }
}
