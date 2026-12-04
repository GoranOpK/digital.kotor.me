<?php

namespace Tests\Feature\Auth;

use App\Identity\CanonicalIdentityWriter;
use App\Models\Competition;
use App\Models\ForeignBranchIdentity;
use App\Models\LegalEntityIdentity;
use App\Models\PhysicalPersonIdentity;
use App\Models\User;
use App\Support\UserType;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesCanonicalUsers;
use Tests\Support\MakesIdentitySnapshots;
use Tests\TestCase;

class RegisterEntrepreneurChoiceTest extends TestCase
{
    use MakesCanonicalUsers;
    use MakesIdentitySnapshots;
    use RefreshDatabase;

    private const CHOICE_MESSAGE = 'Izaberite da li se registrujete kao preduzetnik.';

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

    public function test_form_keeps_izaberite_without_a_preselected_answer(): void
    {
        $html = $this->get('/register')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<select name="registers_as_entrepreneur"[^>]*>\s*<option value="">Izaberite<\/option>/',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/name="registers_as_entrepreneur"[\s\S]*<option value="[01]"[^>]*selected/',
            $html
        );
        $this->assertStringContainsString(self::CHOICE_MESSAGE, $html);
        $this->assertStringContainsString('Da li se registrujete kao preduzetnik?', $html);
    }

    public function test_physical_person_must_choose_yes_or_no(): void
    {
        $payload = $this->registrationHttpPayload('missing-choice@example.test', [
            'jmb' => $this->validJmb(410),
        ]);
        unset($payload['registers_as_entrepreneur']);

        $this->post('/register', $payload)
            ->assertSessionHasErrors(['registers_as_entrepreneur' => self::CHOICE_MESSAGE]);
        $this->assertGuest();
        $this->assertFalse(User::query()->where('email', 'missing-choice@example.test')->exists());
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function rejectedEntrepreneurChoices(): array
    {
        return [
            'empty string' => [''],
            'string two' => ['2'],
            'padded zero' => ['01'],
            'decimal string' => ['1.0'],
            'word da' => ['da'],
            'word true' => ['true'],
            'boolean true' => [true],
            'boolean false' => [false],
            'integer two' => [2],
            'float one' => [1.0],
            'float zero' => [0.0],
            'string array' => [['1']],
            'integer array' => [[1]],
            'zero array' => [['0']],
        ];
    }

    #[DataProvider('rejectedEntrepreneurChoices')]
    public function test_non_exact_zero_and_one_values_are_rejected(mixed $choice): void
    {
        $email = 'rejected-choice-'.md5(json_encode($choice)).'@example.test';
        $payload = $this->registrationHttpPayload($email, [
            'jmb' => $this->validJmb(414),
            'registers_as_entrepreneur' => $choice,
        ]);

        $this->post('/register', $payload)
            ->assertSessionHasErrors(['registers_as_entrepreneur' => self::CHOICE_MESSAGE]);
        $this->assertGuest();
        $this->assertFalse(User::query()->where('email', $email)->exists());
    }

    public function test_integer_zero_and_one_follow_the_same_choice_as_their_strings(): void
    {
        $this->post('/register', $this->registrationHttpPayload('int.zero@example.test', [
            'registers_as_entrepreneur' => 0,
            'jmb' => $this->validJmb(415),
        ]))->assertRedirect(route('verification.notice', absolute: false));

        $physical = User::query()->where('email', 'int.zero@example.test')->firstOrFail();
        $this->assertSame(UserType::PHYSICAL_PERSON, $physical->user_type);
        $this->assertFalse(PhysicalPersonIdentity::query()->firstOrFail()->is_entrepreneur);

        $this->post('/logout');
        $this->post('/register', $this->registrationHttpPayload('int.one@example.test', [
            'registers_as_entrepreneur' => 1,
            'jmb' => $this->validJmb(416),
        ]))
            ->assertSessionHasErrors(['entrepreneur_business_name', 'pib', 'crps_number'])
            ->assertSessionDoesntHaveErrors('registers_as_entrepreneur');
        $this->assertFalse(User::query()->where('email', 'int.one@example.test')->exists());
    }

    public function test_yes_without_pib_and_crps_is_rejected(): void
    {
        $this->post('/register', $this->registrationHttpPayload('ent.missing.choice@example.test', [
            'registers_as_entrepreneur' => '1',
            'jmb' => $this->validJmb(411),
        ]))->assertSessionHasErrors(['entrepreneur_business_name', 'pib', 'crps_number']);

        $this->assertFalse(User::query()->where('email', 'ent.missing.choice@example.test')->exists());
    }

    public function test_yes_with_complete_business_data_registers_an_entrepreneur(): void
    {
        $this->post('/register', $this->registrationHttpPayload('ent.complete.choice@example.test', [
            'registers_as_entrepreneur' => '1',
            'jmb' => $this->validJmb(412),
            'entrepreneur_business_name' => 'Radnja Ana',
            'pib' => $this->validPib(412),
            'crps_number' => $this->validCrps(1, 412),
        ]))->assertRedirect(route('verification.notice', absolute: false));

        $user = User::query()->where('email', 'ent.complete.choice@example.test')->firstOrFail();
        $this->assertSame(UserType::ENTREPRENEUR, $user->user_type);
        $identity = PhysicalPersonIdentity::query()->firstOrFail();
        $this->assertTrue($identity->is_entrepreneur);
        $this->assertSame($this->validPib(412), $identity->pib);
        $this->assertSame($this->validCrps(1, 412), $identity->crps_number);
    }

    public function test_no_registers_a_physical_person_without_pib_or_crps(): void
    {
        $this->post('/register', $this->registrationHttpPayload('fl.no.choice@example.test', [
            'registers_as_entrepreneur' => '0',
            'jmb' => $this->validJmb(413),
            'pib' => null,
            'crps_number' => null,
        ]))->assertRedirect(route('verification.notice', absolute: false));

        $user = User::query()->where('email', 'fl.no.choice@example.test')->firstOrFail();
        $this->assertSame(UserType::PHYSICAL_PERSON, $user->user_type);
        $identity = PhysicalPersonIdentity::query()->firstOrFail();
        $this->assertFalse($identity->is_entrepreneur);
        $this->assertNull($identity->pib);
        $this->assertNull($identity->crps_number);
    }

    /**
     * @return array<string, array{0: string, 1: int|null}>
     */
    public static function otherSubjectTypes(): array
    {
        return [
            'doo' => [UserType::LIMITED_LIABILITY_COMPANY, 5],
            'ad' => [UserType::JOINT_STOCK_COMPANY, 4],
            'od' => [UserType::GENERAL_PARTNERSHIP, 2],
            'kd' => [UserType::LIMITED_PARTNERSHIP, 3],
            'nvo' => [UserType::NGO_ASSOCIATION, null],
            'fondacija' => [UserType::NGO_FOUNDATION, null],
            'sportska organizacija' => [UserType::SPORTS_ORGANIZATION, null],
        ];
    }

    #[DataProvider('otherSubjectTypes')]
    public function test_other_legal_forms_do_not_require_the_entrepreneur_choice(string $businessType, ?int $crpsMark): void
    {
        $serial = 420 + (abs(crc32($businessType)) % 200);
        $email = 'choice.'.substr(md5($businessType), 0, 12).'@example.test';
        $payload = $this->registrationHttpPayload($email, [
            'user_type' => UserType::REGISTRATION_GROUP_LEGAL_ENTITY,
            'business_type' => $businessType,
            'first_name' => null,
            'last_name' => null,
            'residential_status' => null,
            'jmb' => null,
            'legal_name' => 'Subjekt '.$businessType,
            'pib' => $this->validPib($serial),
            'crps_number' => $crpsMark === null ? null : $this->validCrps($crpsMark, $serial),
            'authorized_first_name' => 'Marko',
            'authorized_last_name' => 'Marković',
            'authorized_id_document_type' => 'jmb',
            'authorized_jmb' => $this->validJmb($serial),
        ]);
        unset($payload['registers_as_entrepreneur']);

        $this->post('/register', $payload)->assertRedirect(route('verification.notice', absolute: false));

        $user = User::query()->where('email', $email)->firstOrFail();
        if (UserType::isNgoFoundation($businessType)) {
            $this->assertNull($user->user_type);
        } else {
            $this->assertSame($businessType, $user->user_type);
        }
        $this->assertSame(0, PhysicalPersonIdentity::query()->count());
        $this->assertNotNull(LegalEntityIdentity::query()->value('id'));
    }

    public function test_foreign_branch_does_not_require_the_entrepreneur_choice(): void
    {
        $payload = $this->registrationHttpPayload('choice.dspd@example.test', [
            'user_type' => UserType::FOREIGN_BRANCH,
            'first_name' => null,
            'last_name' => null,
            'residential_status' => null,
            'jmb' => null,
            'foreign_company_name' => 'Foreign Co Ltd',
            'branch_name_in_montenegro' => 'Ogranak Kotor',
            'pib' => $this->validPib(480),
            'crps_number' => $this->validCrps(6, 480),
            'representative_first_name' => 'Jelena',
            'representative_last_name' => 'Jović',
            'representative_id_document_type' => 'jmb',
            'representative_jmb' => $this->validJmb(480),
        ]);
        unset($payload['registers_as_entrepreneur']);

        $this->post('/register', $payload)->assertRedirect(route('verification.notice', absolute: false));

        $user = User::query()->where('email', 'choice.dspd@example.test')->firstOrFail();
        $this->assertSame(UserType::LEGACY_FOREIGN_BRANCH, $user->user_type);
        $this->assertSame($this->validCrps(6, 480), ForeignBranchIdentity::query()->value('crps_number'));
        $this->assertSame(0, PhysicalPersonIdentity::query()->count());
    }

    public function test_existing_physical_person_without_pib_or_crps_can_use_the_portal(): void
    {
        $user = $this->makeKorisnik([
            'email' => 'existing.fl@example.test',
            'user_type' => UserType::PHYSICAL_PERSON,
            'jmb' => $this->validJmb(430),
        ]);
        (new CanonicalIdentityWriter)->createForUser($user, $this->flSnapshot($user, [
            'person' => [
                'jmb' => $this->validJmb(430),
            ],
        ]));

        $identity = PhysicalPersonIdentity::query()->firstOrFail();
        $this->assertFalse($identity->is_entrepreneur);
        $this->assertNull($identity->pib);
        $this->assertNull($identity->crps_number);

        $this->post('/login', [
            'email' => 'existing.fl@example.test',
            'password' => 'password',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')->assertOk();
        $this->get('/profile')->assertOk();

        $youth = $this->publishedCompetition('omladinsko', 'Poziv mladi');
        $women = $this->publishedCompetition('zensko', 'Poziv zene');
        $companies = $this->publishedCompetition('preduzetnici_mikro_mala_i_srednja_preduzeca', 'Poziv mmsp');

        $this->get(route('competitions.index'))->assertOk();
        $this->get(route('competitions.index', ['type' => 'omladinsko']))->assertOk()->assertSee($youth->title);
        $this->get(route('competitions.index', ['type' => 'zensko']))->assertOk()->assertSee($women->title);
        $this->get(route('competitions.index', ['type' => 'preduzetnici_mikro_mala_i_srednja_preduzeca']))->assertOk()->assertSee($companies->title);
        $this->get(route('competitions.show', $youth))->assertOk()->assertSee($youth->title);
        $this->get(route('competitions.show', $women))->assertOk()->assertSee($women->title);
        $this->get(route('competitions.show', $companies))->assertOk()->assertSee($companies->title);

        $identity->refresh();
        $this->assertFalse($identity->is_entrepreneur);
        $this->assertNull($identity->pib);
        $this->assertNull($identity->crps_number);
    }

    private function publishedCompetition(string $type, string $title): Competition
    {
        return Competition::query()->create([
            'title' => $title,
            'description' => 'Opis',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(18)->toDateString(),
            'type' => $type,
            'status' => 'published',
            'year' => (int) now()->year,
            'deadline_days' => 20,
            'published_at' => now()->subDays(2),
        ]);
    }
}
