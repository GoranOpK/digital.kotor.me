<?php

namespace Tests\Feature\Identity;

use App\Identity\CanonicalIdentityWriter;
use App\Models\PhysicalPersonIdentity;
use App\Support\UserType;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\MakesCanonicalUsers;
use Tests\Support\MakesIdentitySnapshots;
use Tests\TestCase;

class CrpsRegistrationNumberColumnMigrationTest extends TestCase
{
    use MakesCanonicalUsers;
    use MakesIdentitySnapshots;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_identity_tables_store_crps_as_varchar_without_a_second_column(): void
    {
        foreach ([
            'physical_person_identities',
            'legal_entity_identities',
            'foreign_branch_identities',
        ] as $table) {
            $this->assertFalse(
                \Illuminate\Support\Facades\Schema::hasColumn($table, 'crps_number_original'),
                $table
            );
            $column = DB::selectOne('SHOW COLUMNS FROM `'.$table.'` WHERE Field = ?', ['crps_number']);
            $this->assertNotNull($column, $table);
            $this->assertSame('varchar(30)', $column->Type, $table);
            $this->assertSame('YES', $column->Null, $table);
        }
    }

    public function test_rollback_checks_every_identity_table_and_refuses_to_narrow_a_complete_record(): void
    {
        $user = $this->makeKorisnik(['user_type' => UserType::ENTREPRENEUR, 'email' => 'rollback.crps@example.test']);
        (new CanonicalIdentityWriter)->createForUser($user, $this->flSnapshot($user, [
            'person' => [
                'isEntrepreneur' => true,
                'entrepreneurBusinessName' => 'Radnja Ana',
                'pib' => '12345672',
                'crpsNumber' => '1 - 0006453 / 006',
            ],
        ]));
        $this->assertGreaterThan(8, strlen((string) PhysicalPersonIdentity::query()->value('crps_number')));

        $migration = require base_path('database/migrations/2026_12_03_080000_store_complete_crps_number_on_identity_tables.php');

        try {
            $migration->down();
            $this->fail('Rollback must not narrow a column that holds a complete CRPS record.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('physical_person_identities', $e->getMessage());
            $this->assertStringContainsString('would be truncated', $e->getMessage());
        }

        $column = DB::selectOne('SHOW COLUMNS FROM `physical_person_identities` WHERE Field = ?', ['crps_number']);
        $this->assertSame('varchar(30)', $column->Type);
        $this->assertSame('1 - 0006453 / 006', PhysicalPersonIdentity::query()->value('crps_number'));
    }
}
