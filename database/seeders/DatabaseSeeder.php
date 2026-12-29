<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Dozvoljen je samo u local i testing okruženju.
     * SuperAdminSeeder, KkAdministratorSeeder i CompetitionAdminSeeder
     * pokreću se isključivo izričitim --class.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'DatabaseSeeder nije dozvoljen van lokalnog i testnog okruženja. Administrativni nalozi se kreiraju samo izričitim --class.'
            );
        }

        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
        ]);
    }
}
