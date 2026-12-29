<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CompetitionAdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KkAdministratorSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class AdminAccountProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private const KK_EMAIL = 'kk-sec-001@example.com';

    private const KK_PASSWORD = 'kk-sec-test-pass';

    private const COMPETITION_EMAIL = 'competition-sec-001@example.com';

    private const COMPETITION_PASSWORD = 'competition-sec-pass';

    private const OLD_PASSWORD = 'existing-user-pass';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('opstinakotor_digital_testing', $this->expectedTestDatabase());
        $this->assertSame('testing', app()->environment());

        config()->set('provisioning.kk_admin.email', self::KK_EMAIL);
        config()->set('provisioning.kk_admin.password', self::KK_PASSWORD);
        config()->set('provisioning.competition_admin.email', self::COMPETITION_EMAIL);
        config()->set('provisioning.competition_admin.password', self::COMPETITION_PASSWORD);

        $this->seed(RoleSeeder::class);
    }

    public function test_kk_admin_is_created_only_by_its_own_seeder_and_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertNull(User::where('email', self::KK_EMAIL)->first());

        $leaked = false;
        Log::listen(function ($message) use (&$leaked): void {
            $text = json_encode($message->context).' '.$message->message;
            if (str_contains($text, self::KK_PASSWORD) || str_contains($text, self::KK_EMAIL)) {
                $leaked = true;
            }
        });
        Artisan::call('db:seed', ['--class' => KkAdministratorSeeder::class]);
        $output = Artisan::output();

        $admin = User::where('email', self::KK_EMAIL)->firstOrFail();

        $this->assertSame('kk_admin', $admin->role->name);
        $this->assertSame('active', $admin->activation_status);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check(self::KK_PASSWORD, $admin->password));
        $this->assertStringNotContainsString(self::KK_PASSWORD, $output);
        $this->assertStringNotContainsString(self::KK_EMAIL, $output);
        $this->assertStringContainsString('KK administrator je kreiran.', $output);
        $this->assertFalse($leaked);

        $this->post('/login', [
            'email' => self::KK_EMAIL,
            'password' => self::KK_PASSWORD,
        ])->assertRedirect();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_competition_admin_is_created_only_by_its_own_seeder(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertNull(User::where('email', self::COMPETITION_EMAIL)->first());

        Artisan::call('db:seed', ['--class' => CompetitionAdminSeeder::class]);
        $output = Artisan::output();

        $admin = User::where('email', self::COMPETITION_EMAIL)->firstOrFail();
        $this->assertSame('konkurs_admin', $admin->role->name);
        $this->assertSame('active', $admin->activation_status);
        $this->assertTrue(Hash::check(self::COMPETITION_PASSWORD, $admin->password));
        $this->assertStringNotContainsString(self::COMPETITION_PASSWORD, $output);
        $this->assertStringNotContainsString(self::COMPETITION_EMAIL, $output);
        $this->assertStringContainsString('Administrator konkursa je kreiran.', $output);
    }

    public function test_existing_kk_account_is_left_completely_unchanged(): void
    {
        $user = $this->existingUser(self::KK_EMAIL, 'korisnik', 'active');
        $before = $this->snapshot($user);

        $this->seed(KkAdministratorSeeder::class);

        $this->assertSame($before, $this->snapshot($user));
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
        $this->assertSame(1, User::where('email', self::KK_EMAIL)->count());
    }

    public function test_existing_competition_account_is_left_completely_unchanged(): void
    {
        $user = $this->existingUser(self::COMPETITION_EMAIL, 'komisija', 'active');
        $before = $this->snapshot($user);

        $this->seed(CompetitionAdminSeeder::class);

        $this->assertSame($before, $this->snapshot($user));
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_deactivated_accounts_stay_deactivated(): void
    {
        $kk = $this->existingUser(self::KK_EMAIL, 'kk_admin', 'deactivated');
        $competition = $this->existingUser(self::COMPETITION_EMAIL, 'konkurs_admin', 'deactivated');
        $kkBefore = $this->snapshot($kk);
        $competitionBefore = $this->snapshot($competition);

        $this->seed(KkAdministratorSeeder::class);
        $this->seed(CompetitionAdminSeeder::class);

        $this->assertSame($kkBefore, $this->snapshot($kk));
        $this->assertSame($competitionBefore, $this->snapshot($competition));
        $this->assertSame('deactivated', $kk->fresh()->activation_status);
        $this->assertSame('deactivated', $competition->fresh()->activation_status);
    }

    public function test_missing_or_invalid_configuration_writes_nothing(): void
    {
        $before = User::count();

        foreach ([
            ['', ''],
            ['not-an-email', self::KK_PASSWORD],
            [self::KK_EMAIL, 'short-pass'],
        ] as [$email, $password]) {
            config()->set('provisioning.kk_admin.email', $email);
            config()->set('provisioning.kk_admin.password', $password);

            try {
                $this->seed(KkAdministratorSeeder::class);
                $this->fail('Očekivan prekid prije upisa.');
            } catch (RuntimeException $exception) {
                $this->assertStringNotContainsString(self::KK_PASSWORD, $exception->getMessage());
                $this->assertStringNotContainsString('short-pass', $exception->getMessage());
            }
        }

        $this->assertSame($before, User::count());
        $this->assertNull(User::where('email', self::KK_EMAIL)->first());
    }

    public function test_invalid_configuration_does_not_change_an_existing_account(): void
    {
        $user = $this->existingUser(self::KK_EMAIL, 'kk_admin', 'active');
        $before = $this->snapshot($user);
        config()->set('provisioning.kk_admin.password', '');

        try {
            $this->seed(KkAdministratorSeeder::class);
            $this->fail('Očekivan prekid prije upisa.');
        } catch (RuntimeException) {
            //
        }

        $this->assertSame($before, $this->snapshot($user));
    }

    public function test_database_seeder_refuses_production_before_any_write(): void
    {
        $roles = Role::count();
        $users = User::count();
        $this->app['env'] = 'production';

        try {
            app(DatabaseSeeder::class)->run();
            $this->fail('DatabaseSeeder je upisao podatke van dozvoljenog okruženja.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('nije dozvoljen', $exception->getMessage());
        }

        $this->assertSame($roles, Role::count());
        $this->assertSame($users, User::count());
    }

    public function test_user_seeder_refuses_production_and_skips_existing_demo_users(): void
    {
        $this->app['env'] = 'production';

        try {
            app(UserSeeder::class)->run();
            $this->fail('UserSeeder je upisao podatke van dozvoljenog okruženja.');
        } catch (RuntimeException) {
            //
        }

        $this->assertSame(0, User::count());

        $this->app['env'] = 'testing';
        $existing = User::forceCreate([
            'name' => 'Sačuvani admin',
            'email' => 'admin@example.com',
            'password' => Hash::make(self::OLD_PASSWORD),
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $before = $this->snapshot($existing);

        $this->seed(UserSeeder::class);

        $this->assertSame($before, $this->snapshot($existing));
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $existing->fresh()->password));
        $this->assertNotNull(User::where('email', 'komisija@example.com')->first());
        $this->assertNotNull(User::where('email', 'prijavitelj@example.com')->first());
    }

    public function test_repeat_local_seed_does_not_reset_demo_users_or_create_admins(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $hash = $admin->password;

        $this->seed(UserSeeder::class);

        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
        $this->assertNull(User::where('email', self::KK_EMAIL)->first());
        $this->assertNull(User::where('email', self::COMPETITION_EMAIL)->first());
    }

    public function test_seeders_do_not_touch_competition_identity_or_commission_rows(): void
    {
        $before = [
            'applications' => DB::table('applications')->count(),
            'commission_members' => DB::table('commission_members')->count(),
            'platform_identities' => DB::table('platform_identities')->count(),
            'commissions' => DB::table('commissions')->count(),
        ];

        $this->seed(DatabaseSeeder::class);
        $this->seed(KkAdministratorSeeder::class);
        $this->seed(CompetitionAdminSeeder::class);

        $this->assertSame($before, [
            'applications' => DB::table('applications')->count(),
            'commission_members' => DB::table('commission_members')->count(),
            'platform_identities' => DB::table('platform_identities')->count(),
            'commissions' => DB::table('commissions')->count(),
        ]);
    }

    private function existingUser(string $email, string $role, string $status): User
    {
        return User::forceCreate([
            'name' => 'Postojeći korisnik',
            'first_name' => 'Postojeći',
            'last_name' => 'Korisnik',
            'email' => $email,
            'password' => Hash::make(self::OLD_PASSWORD),
            'role_id' => Role::where('name', $role)->firstOrFail()->id,
            'activation_status' => $status,
            'email_verified_at' => now()->subDay(),
            'user_type' => 'Fizičko lice',
            'residential_status' => 'resident',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        $fresh = $user->fresh();
        $attributes = $fresh->getAttributes();

        return [
            'email' => $attributes['email'],
            'password' => $attributes['password'],
            'role_id' => $attributes['role_id'],
            'activation_status' => $attributes['activation_status'],
            'name' => $attributes['name'],
            'first_name' => $attributes['first_name'],
            'last_name' => $attributes['last_name'],
            'user_type' => $attributes['user_type'],
            'residential_status' => $attributes['residential_status'],
            'email_verified_at' => (string) $attributes['email_verified_at'],
            'updated_at' => (string) $attributes['updated_at'],
        ];
    }
}
