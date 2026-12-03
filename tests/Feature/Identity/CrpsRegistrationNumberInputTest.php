<?php

namespace Tests\Feature\Identity;

use App\Identity\CanonicalIdentityReader;
use App\Identity\IdentitySnapshot;
use App\Identity\CanonicalIdentityWriter;
use App\Identity\Runtime\CurrentIdentityResolver;
use App\Identity\Runtime\DerivedUserTypeMirror;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use App\Models\Application;
use App\Models\Competition;
use App\Models\LegalEntityIdentity;
use App\Models\PhysicalPersonIdentity;
use App\Models\Role;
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

        $this->assertCrpsInputHasNoMaxLength($html, 'crps_number');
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
            $this->assertSame($payload['crps_number'], $this->storedCrpsOriginal($user));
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

        $this->post('/register', $this->entrepreneurPayload('ent.toolong@example.test', [
            'crps_number' => $this->crpsLongerThanThirtyWhosePrefixIsValid(1),
            'pib' => $this->validPib(514),
            'jmb' => $this->validJmb(514),
        ]))->assertSessionHasErrors([
            'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_TOO_LONG,
        ]);

        $this->post('/register', $this->entrepreneurPayload('ent.suffix@example.test', [
            'crps_number' => '1-0006453/',
            'pib' => $this->validPib(515),
            'jmb' => $this->validJmb(515),
        ]))->assertSessionHasErrors([
            'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE,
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
        $this->assertCrpsInputHasNoMaxLength($page, 'crps_number');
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

        $legal = LegalEntityIdentity::query()->firstOrFail();
        $this->assertSame('50006453', $legal->crps_number);
        $this->assertSame('5 - 0006453 / 006', $legal->crps_number_original);
        $this->assertSame('12345672', $legal->pib);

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

        $person = PhysicalPersonIdentity::query()->firstOrFail();
        $this->assertSame('10006453', $person->crps_number);
        $this->assertSame('1-0006453/006', $person->crps_number_original);
    }

    public function test_profile_edit_stores_formatted_crps_without_changing_submitted_applications(): void
    {
        $entrepreneur = $this->seedEntrepreneur(81);
        $profile = $this->actingAs($entrepreneur)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertCrpsInputHasNoMaxLength($profile, 'crps_number');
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
        $this->assertCrpsInputHasNoMaxLength($dooPage, 'authorized_entity_crps');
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

    public function test_profile_edit_stores_formatted_crps_for_every_collected_legal_form(): void
    {
        $entrepreneur = $this->seedEntrepreneur(91);
        $this->assertProfileCrpsEdit($entrepreneur, 'crps_number', '1 - 0006453 / 006', '10006453', $this->entrepreneurProfilePayload($entrepreneur, [
            'crps_number' => '1 - 0006453 / 006',
            'entrepreneur_business_name' => 'Radnja 91',
            'pib' => $this->validPib(91),
            'jmb' => $this->validJmb(91),
        ]));

        $companies = [
            [UserType::GENERAL_PARTNERSHIP, LegalEntityIdentity::FORM_OD, 2, 92, '2-0006453', '20006453'],
            [UserType::LIMITED_PARTNERSHIP, LegalEntityIdentity::FORM_KD, 3, 93, '3 - 0006453', '30006453'],
            [UserType::JOINT_STOCK_COMPANY, LegalEntityIdentity::FORM_AD, 4, 94, '4-0006453/006', '40006453'],
            [UserType::LIMITED_LIABILITY_COMPANY, LegalEntityIdentity::FORM_DOO, 5, 95, '5 - 0006453 / 006', '50006453'],
        ];
        foreach ($companies as [$type, $form, $mark, $serial, $input, $expected]) {
            $company = $this->domesticCompany($type, $form, $mark, $serial);
            $this->assertProfileCrpsEdit($company, 'authorized_entity_crps', $input, $expected, $this->companyProfilePayload($company, [
                'crps_number' => $input,
                'jmb' => $this->validJmb($serial),
            ]));
        }
    }

    public function test_foreign_branch_profile_saves_crps_without_changing_other_identifiers_or_applications(): void
    {
        $this->post('/register', $this->dspdPayload('dspd.profile@example.test', [
            'crps_number' => '60000001',
        ]))->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'dspd.profile@example.test')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();
        $before = (new CanonicalIdentityReader)->forUser($user);
        $application = $this->submittedApplication($user, 'preduzetnici_mikro_mala_i_srednja_preduzeca', '60000001');

        $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertCrpsInputHasNoMaxLength($html, 'foreign_branch_crps');
        $this->assertStringContainsString(CrpsRegistrationNumberNormalizer::INPUT_HINT, $html);
        $this->assertStringContainsString('value="60000001"', $this->crpsTag($html, 'foreign_branch_crps'));

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'first_name' => 'Novo',
                'last_name' => 'Ime',
                'email' => $user->email,
                'phone' => '+38267000099',
                'address' => 'Njegoševa 12',
                'city' => 'Kotor',
                'user_type' => UserType::LEGACY_FOREIGN_BRANCH,
                'company_name' => 'Drugi naziv',
                'pib' => $this->validPib(499),
                'crps_number' => '6-0006453/006',
            ])
            ->assertForbidden();

        $this->assertSame('60000001', $this->storedCrps($user->fresh()));
        $this->assertForeignBranchIdentifiersUnchanged($user, $before);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.crps.update'), [
                'crps_number' => '5-0006453',
                'pib' => $this->validPib(498),
                'first_name' => 'Novo',
                'jmb' => $this->validJmb(498),
            ])
            ->assertSessionHasErrors([
                'crps_number' => 'CRPS registracioni broj ne odgovara dijelu stranog privrednog društva.',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.crps.update'), [
                'crps_number' => $this->crpsLongerThanThirtyWhosePrefixIsValid(6),
            ])
            ->assertSessionHasErrors([
                'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_TOO_LONG,
            ]);

        $this->assertSame('60000001', $this->storedCrps($user->fresh()));
        $this->assertForeignBranchIdentifiersUnchanged($user, $before);
        $this->assertSame('60000001', $application->fresh()->crps_number);

        $this->actingAs($user)
            ->put(route('profile.crps.update'), [
                'crps_number' => '6 - 0006453 / 006',
                'pib' => $this->validPib(497),
                'first_name' => 'Novo',
                'jmb' => $this->validJmb(497),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('60006453', $this->storedCrps($user->fresh()));
        $this->assertForeignBranchIdentifiersUnchanged($user, $before);
        $this->assertSame('60000001', $application->fresh()->crps_number);
        $this->assertSame('submitted', $application->fresh()->status);

        $reloaded = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertSame('6 - 0006453 / 006', $this->storedCrpsOriginal($user->fresh()));
        $this->assertStringContainsString('value="6 - 0006453 / 006"', $this->crpsTag($reloaded, 'foreign_branch_crps'));

        config(['identity.canonical_write' => false]);
        $locked = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertStringNotContainsString('id="foreign_branch_crps"', $locked);
        $this->actingAs($user)
            ->put(route('profile.crps.update'), ['crps_number' => '6-0000001'])
            ->assertForbidden();
        $this->assertSame('60006453', $this->storedCrps($user->fresh()));
    }

    public function test_user_who_is_not_a_foreign_branch_cannot_use_the_foreign_branch_crps_route(): void
    {
        $entrepreneur = $this->seedEntrepreneur(71);
        $entrepreneurCrps = $this->storedCrps($entrepreneur);
        $this->actingAs($entrepreneur)
            ->put(route('profile.crps.update'), ['crps_number' => '6-0006453/006'])
            ->assertForbidden();
        $this->assertSame($entrepreneurCrps, $this->storedCrps($entrepreneur->fresh()));

        $company = $this->domesticCompany(UserType::LIMITED_LIABILITY_COMPANY, LegalEntityIdentity::FORM_DOO, 5, 72);
        $companyCrps = $this->storedCrps($company);
        $this->actingAs($company)
            ->put(route('profile.crps.update'), ['crps_number' => '6-0006453'])
            ->assertForbidden();
        $this->assertSame($companyCrps, $this->storedCrps($company->fresh()));

        $physical = $this->makeKorisnik(['jmb' => $this->validJmb(73), 'email' => 'fl.crps-route@example.test']);
        $this->actingAs($physical)
            ->put(route('profile.crps.update'), ['crps_number' => '6-0006453'])
            ->assertForbidden();
    }

    public function test_each_accepted_format_is_stored_and_shown_unchanged(): void
    {
        $formats = [
            '50006453',
            '5-0006453',
            '5 - 0006453',
            '5-0006453/006',
            '5 - 0006453 / 006',
        ];

        foreach ($formats as $index => $format) {
            $serial = 20 + $index;
            $this->post('/register', $this->legalPayload(UserType::LIMITED_LIABILITY_COMPANY, 'doo.format.'.$serial.'@example.test', $serial, [
                'crps_number' => $format,
            ]))->assertSessionHasNoErrors()->assertRedirect();

            $user = User::query()->where('email', 'doo.format.'.$serial.'@example.test')->firstOrFail();
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->assertSame('50006453', $this->storedCrps($user));
            $this->assertSame($format, $this->storedCrpsOriginal($user));

            $profile = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
            $this->assertStringContainsString('value="'.$format.'"', $this->crpsTag($profile, 'authorized_entity_crps'));
            $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($format, false);
            Auth::logout();
        }
    }

    public function test_client_supplied_original_field_is_ignored(): void
    {
        $this->post('/register', $this->legalPayload(UserType::JOINT_STOCK_COMPANY, 'ad.spoof@example.test', 30, [
            'crps_number' => '4 - 0006453 / 006',
            'crps_number_original' => '9-9999999/999',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $user = User::query()->where('email', 'ad.spoof@example.test')->firstOrFail();
        $this->assertSame('40006453', $this->storedCrps($user));
        $this->assertSame('4 - 0006453 / 006', $this->storedCrpsOriginal($user));
    }

    public function test_other_profile_changes_keep_the_stored_original_and_legacy_rows_keep_the_fallback(): void
    {
        $legacy = $this->seedEntrepreneur(731);
        $legacyCrps = $this->storedCrps($legacy);
        $this->assertNull($this->storedCrpsOriginal($legacy));

        $legacyPage = $this->actingAs($legacy)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertStringContainsString('value="'.$legacyCrps.'"', $this->crpsTag($legacyPage, 'crps_number'));

        $this->actingAs($legacy)
            ->put(route('profile.update'), $this->entrepreneurProfilePayload($legacy, [
                'phone' => '+38267111731',
                'city' => 'Dobrota',
                'pib' => $this->validPib(731),
                'jmb' => $this->validJmb(731),
                'crps_number' => $legacyCrps,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($legacyCrps, $this->storedCrps($legacy->fresh()));
        $this->assertNull($this->storedCrpsOriginal($legacy->fresh()));
        $this->assertSame('Dobrota', (new CanonicalIdentityReader)->forUser($legacy->fresh())->city);

        $formatted = '1 - 0006453 / 006';
        $this->actingAs($legacy)
            ->put(route('profile.update'), $this->entrepreneurProfilePayload($legacy, [
                'crps_number' => $formatted,
                'city' => 'Dobrota',
                'pib' => $this->validPib(731),
                'jmb' => $this->validJmb(731),
            ]))
            ->assertSessionHasNoErrors();
        $this->assertSame('10006453', $this->storedCrps($legacy->fresh()));
        $this->assertSame($formatted, $this->storedCrpsOriginal($legacy->fresh()));

        $this->actingAs($legacy)
            ->put(route('profile.update'), $this->entrepreneurProfilePayload($legacy, [
                'phone' => '+38267111732',
                'entrepreneur_business_name' => 'Radnja bez izmjene CRPS',
                'crps_number' => $formatted,
                'city' => 'Dobrota',
                'pib' => $this->validPib(731),
                'jmb' => $this->validJmb(731),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('10006453', $this->storedCrps($legacy->fresh()));
        $this->assertSame($formatted, $this->storedCrpsOriginal($legacy->fresh()));
        $this->assertSame('Radnja bez izmjene CRPS', (new CanonicalIdentityReader)->forUser($legacy->fresh())->physicalPerson->entrepreneurBusinessName);

        $revised = '1-0006453/007';
        $this->actingAs($legacy)
            ->put(route('profile.update'), $this->entrepreneurProfilePayload($legacy, [
                'crps_number' => $revised,
                'city' => 'Dobrota',
                'entrepreneur_business_name' => 'Radnja bez izmjene CRPS',
                'pib' => $this->validPib(731),
                'jmb' => $this->validJmb(731),
            ]))
            ->assertSessionHasNoErrors();
        $this->assertSame('10006453', $this->storedCrps($legacy->fresh()));
        $this->assertSame($revised, $this->storedCrpsOriginal($legacy->fresh()));

        $admin = User::factory()->create([
            'role_id' => Role::where('name', 'admin')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->actingAs($admin)
            ->put(route('admin.users.update', $legacy), [
                'first_name' => 'Mila',
                'last_name' => 'Milić',
                'email' => $legacy->email,
                'phone' => '+38267111733',
                'role_id' => $legacy->role_id,
                'activation_status' => 'active',
            ])
            ->assertRedirect(route('admin.users.show', $legacy));

        $this->assertSame('10006453', $this->storedCrps($legacy->fresh()));
        $this->assertSame($revised, $this->storedCrpsOriginal($legacy->fresh()));
        $this->actingAs($admin)
            ->get(route('admin.users.show', $legacy))
            ->assertOk()
            ->assertSee($revised, false);
    }

    public function test_new_competition_forms_receive_the_original_and_locked_applications_stay_unchanged(): void
    {
        $company = $this->domesticCompany(UserType::LIMITED_LIABILITY_COMPANY, LegalEntityIdentity::FORM_DOO, 5, 740);
        $historical = '50000740';
        $competition = $this->openCompetition('omladinsko');
        $locked = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $company->id,
            'applicant_type' => 'privredno_drustvo',
            'registration_form' => UserType::LIMITED_LIABILITY_COMPANY,
            'business_stage' => 'razvoj',
            'business_area' => 'Usluge',
            'business_plan_name' => 'Podneseni plan omladinsko',
            'is_registered' => true,
            'crps_number' => $historical,
            'pib' => $this->validPib(740),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $original = '5 - 0006453 / 006';
        $this->actingAs($company)
            ->put(route('profile.update'), $this->companyProfilePayload($company, [
                'crps_number' => $original,
                'jmb' => $this->validJmb(740),
            ]))
            ->assertSessionHasNoErrors();

        $locked->refresh();
        $this->assertSame($historical, $locked->crps_number);
        $this->assertSame('submitted', $locked->status);
        $this->assertStringContainsString('CRPS broj: '.$historical, $locked->getObrazacTextForEmail());
        $this->assertStringNotContainsString($original, $locked->getObrazacTextForEmail());

        $lockedForm = $this->actingAs($company)
            ->get(route('applications.create', $competition).'?application_id='.$locked->id)
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression(
            '/name="crps_number"[^>]*value="'.preg_quote($historical, '/').'"/',
            $lockedForm
        );

        foreach (['omladinsko', 'zensko'] as $type) {
            $open = $this->openCompetition($type);
            $token = $this->issueStartToken($company, $open);
            $html = $this->actingAs($company)
                ->get(route('applications.create', ['competition' => $open, 'start_token' => $token]))
                ->assertOk()
                ->getContent();
            $this->assertMatchesRegularExpression(
                '/name="crps_number"[^>]*value="'.preg_quote($original, '/').'"/',
                $html
            );

            $this->actingAs($company)
                ->post(route('applications.store', $open), [
                    'save_as_draft' => '1',
                    'start_context_token' => $token,
                    'business_plan_name' => 'Novi plan '.$type,
                    'business_area' => 'Usluge',
                    'doo_jmbg' => $this->validJmb(740),
                    'crps_number' => $original,
                    'pib' => $this->validPib(740),
                ])
                ->assertSessionHasNoErrors();

            $draft = Application::query()->where('user_id', $company->id)->where('competition_id', $open->id)->firstOrFail();
            $this->assertSame('draft', $draft->status);
            $this->assertSame($original, $draft->crps_number);
            $this->assertStringContainsString('CRPS broj: '.$original, $draft->getObrazacTextForEmail());
        }

        $this->assertSame($historical, $locked->fresh()->crps_number);
        $this->assertSame('submitted', $locked->fresh()->status);
    }

    private function storedCrps(User $user): ?string
    {
        $snapshot = (new CanonicalIdentityReader)->forUser($user);

        return $snapshot->physicalPerson?->crpsNumber
            ?? $snapshot->legalEntity?->crpsNumber
            ?? $snapshot->foreignBranch?->crpsNumber;
    }

    private function storedCrpsOriginal(User $user): ?string
    {
        $snapshot = (new CanonicalIdentityReader)->forUser($user);

        return $snapshot->physicalPerson?->crpsNumberOriginal
            ?? $snapshot->legalEntity?->crpsNumberOriginal
            ?? $snapshot->foreignBranch?->crpsNumberOriginal;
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

    private function openCompetition(string $type): Competition
    {
        return Competition::create([
            'title' => 'Original CRPS '.$type.' '.uniqid(),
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

    private function issueStartToken(User $user, Competition $competition): string
    {
        $response = $this->actingAs($user)->post(route('applications.start', $competition), [
            'business_stage' => 'razvoj',
        ]);
        $response->assertRedirect();
        $query = [];
        parse_str((string) parse_url((string) $response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('start_token', $query);

        return $query['start_token'];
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

    private function assertCrpsInputHasNoMaxLength(string $html, string $id): void
    {
        $tag = $this->crpsTag($html, $id);
        $this->assertNotSame('', $tag, $id);
        $this->assertStringNotContainsString('maxlength', $tag, $id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertProfileCrpsEdit(User $user, string $fieldId, string $input, string $expected, array $payload): void
    {
        $payload['crps_number'] = $input;
        $original = $this->storedCrps($user);
        $before = (new CanonicalIdentityReader)->forUser($user);
        $pib = $before->physicalPerson?->pib ?? $before->legalEntity?->pib;
        $jmb = $before->physicalPerson?->jmb ?? $before->legalEntity?->authorizedPerson?->jmb;
        $application = $this->submittedApplication($user, 'zensko', (string) $original);

        $page = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertCrpsInputHasNoMaxLength($page, $fieldId);
        $this->assertStringContainsString(CrpsRegistrationNumberNormalizer::INPUT_HINT, $page);

        $invalid = $payload;
        $invalid['crps_number'] = str_starts_with($expected, '1') ? '5-0006453' : '1-0006453';
        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), $invalid)
            ->assertSessionHasErrors('crps_number')
            ->assertRedirect(route('profile.edit'));
        $this->assertSame($original, $this->storedCrps($user->fresh()));

        $tooLong = $payload;
        $tooLong['crps_number'] = $this->crpsLongerThanThirtyWhosePrefixIsValid((int) $expected[0]);
        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), $tooLong)
            ->assertSessionHasErrors([
                'crps_number' => CrpsRegistrationNumberNormalizer::MESSAGE_TOO_LONG,
            ]);
        $this->assertSame($original, $this->storedCrps($user->fresh()));

        $this->actingAs($user)
            ->put(route('profile.update'), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertSame($expected, $this->storedCrps($user->fresh()));
        $this->assertSame($input, $this->storedCrpsOriginal($user->fresh()));
        $after = (new CanonicalIdentityReader)->forUser($user->fresh());
        $this->assertSame($pib, $after->physicalPerson?->pib ?? $after->legalEntity?->pib);
        $this->assertSame($jmb, $after->physicalPerson?->jmb ?? $after->legalEntity?->authorizedPerson?->jmb);
        $this->assertSame($original, $application->fresh()->crps_number);
        $this->assertSame('submitted', $application->fresh()->status);

        $reloaded = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertStringContainsString('value="'.$input.'"', $this->crpsTag($reloaded, $fieldId));
    }

    private function assertForeignBranchIdentifiersUnchanged(User $user, IdentitySnapshot $before): void
    {
        $saved = (new CanonicalIdentityReader)->forUser($user->fresh())->foreignBranch;
        $stored = $before->foreignBranch;
        $this->assertNotNull($saved);
        $this->assertNotNull($stored);
        $this->assertSame($stored->pib, $saved->pib);
        $this->assertSame($stored->foreignCompanyName, $saved->foreignCompanyName);
        $this->assertSame($stored->branchNameInMontenegro, $saved->branchNameInMontenegro);
        $this->assertSame($stored->streetAndNumber, $saved->streetAndNumber);
        $this->assertSame($stored->city, $saved->city);
        $this->assertSame($stored->representative?->firstName, $saved->representative?->firstName);
        $this->assertSame($stored->representative?->lastName, $saved->representative?->lastName);
        $this->assertSame($stored->representative?->jmb, $saved->representative?->jmb);
        $this->assertSame($stored->representative?->passportNumber, $saved->representative?->passportNumber);
        $this->assertSame(UserType::LEGACY_FOREIGN_BRANCH, $user->fresh()->user_type);
    }

    private function crpsLongerThanThirtyWhosePrefixIsValid(int $mark): string
    {
        $prefix = $mark.str_repeat(' ', 8).'-'.str_repeat(' ', 9).'0006453/006';
        $this->assertSame(30, mb_strlen($prefix));
        $this->assertTrue((new CrpsRegistrationNumberNormalizer)->normalize($prefix)->accepted());

        return $prefix.'9';
    }
}
