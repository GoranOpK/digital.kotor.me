<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class KkAdministratorSeeder extends Seeder
{
    /**
     * Kreira kalendarskog administratora samo iz konfiguracije i samo ako nalog još ne postoji.
     * Postojeći korisnik se ne mijenja. Nije dio DatabaseSeeder lanca.
     */
    public function run(): void
    {
        $role = Role::where('name', 'kk_admin')->first();

        if (! $role) {
            throw new RuntimeException('KK administrator nije kreiran: rola kk_admin ne postoji. Prvo pokrenite RoleSeeder.');
        }

        $email = trim((string) config('provisioning.kk_admin.email'));
        $password = (string) config('provisioning.kk_admin.password');
        $this->assertCredentials($email, $password);

        $created = $this->createIfMissing($role->id, $email, $password);

        $this->command?->info($created
            ? 'KK administrator je kreiran.'
            : 'KK administrator već postoji.');
    }

    private function createIfMissing(int $roleId, string $email, string $password): bool
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            if (User::query()->where('email', $email)->exists()) {
                return false;
            }

            try {
                User::forceCreate([
                    'name' => 'KK Administrator',
                    'first_name' => 'KK',
                    'last_name' => 'Administrator',
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role_id' => $roleId,
                    'activation_status' => 'active',
                    'email_verified_at' => now(),
                    'user_type' => null,
                    'residential_status' => null,
                ]);

                return true;
            } catch (QueryException $exception) {
                if (User::query()->where('email', $email)->exists()) {
                    return false;
                }

                if (($this->isDuplicateEmail($exception) || $this->isDeadlock($exception)) && $attempt < 5) {
                    continue;
                }

                throw new RuntimeException('KK administrator nije kreiran: konkurentni upis nije uspio.');
            }
        }

        throw new RuntimeException('KK administrator nije kreiran: konkurentni upis nije uspio.');
    }

    private function assertCredentials(string $email, string $password): void
    {
        if ($email === '' || $password === '') {
            throw new RuntimeException('KK administrator nije kreiran: postavite KK_ADMIN_EMAIL i KK_ADMIN_PASSWORD.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('KK administrator nije kreiran: KK_ADMIN_EMAIL nije validan.');
        }

        if (mb_strlen($password) < 12) {
            throw new RuntimeException('KK administrator nije kreiran: lozinka mora imati najmanje 12 karaktera.');
        }
    }

    private function isDuplicateEmail(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return $driverCode === 1062;
    }

    private function isDeadlock(QueryException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1213;
    }
}
