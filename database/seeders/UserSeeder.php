<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Demo korisnici za lokalno i testno okruženje.
     * Postojeći email se preskače. Superadmin se ne kreira ovdje.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo korisnici se kreiraju samo u lokalnom i testnom okruženju.');
        }

        $this->createIfMissing([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => 1,
        ]);

        $this->createIfMissing([
            'name' => 'Komisija',
            'email' => 'komisija@example.com',
            'password' => Hash::make('password'),
            'role_id' => 2,
        ]);

        $this->createIfMissing([
            'name' => 'Prijavitelj',
            'email' => 'prijavitelj@example.com',
            'password' => Hash::make('password'),
            'role_id' => 3,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createIfMissing(array $attributes): void
    {
        if (User::query()->where('email', $attributes['email'])->exists()) {
            return;
        }

        try {
            User::create($attributes);
        } catch (QueryException $exception) {
            $sqlState = (string) ($exception->errorInfo[0] ?? '');
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($sqlState === '23000' && $driverCode === 1062) {
                return;
            }

            throw $exception;
        }
    }
}
