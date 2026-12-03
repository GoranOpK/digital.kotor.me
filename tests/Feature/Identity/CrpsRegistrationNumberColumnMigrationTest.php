<?php

namespace Tests\Feature\Identity;

use App\Identity\CanonicalIdentityWriter;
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
        $writer = new CanonicalIdentityWriter;
        $entrepreneur = $this->makeKorisnik([
            'user_type' => UserType::ENTREPRENEUR,
            'email' => 'rollback.fl@example.test',
            'jmb' => $this->validJmb(81),
        ]);
        $writer->createForUser($entrepreneur, $this->flSnapshot($entrepreneur, [
            'person' => [
                'isEntrepreneur' => true,
                'entrepreneurBusinessName' => 'Radnja Ana',
                'pib' => $this->validPib(81),
                'crpsNumber' => '10000001',
            ],
        ]));
        $company = $this->makeKorisnik([
            'user_type' => UserType::LIMITED_LIABILITY_COMPANY,
            'email' => 'rollback.pl@example.test',
            'jmb' => $this->validJmb(82),
        ]);
        $writer->createForUser($company, $this->plSnapshot($company, [], [
            'pib' => $this->validPib(82),
            'crpsNumber' => '50000001',
        ]));
        $branch = $this->makeKorisnik([
            'email' => 'rollback.dspd@example.test',
            'jmb' => $this->validJmb(83),
        ]);
        $writer->createForUser($branch, $this->dspdSnapshot($branch));

        $stored = [
            'physical_person_identities' => '10000001',
            'legal_entity_identities' => '50000001',
            'foreign_branch_identities' => '60000001',
        ];
        $complete = '6 - 0006453 / 006';
        $migration = require base_path('database/migrations/2026_12_03_080000_store_complete_crps_number_on_identity_tables.php');

        foreach ($stored as $longTable => $shortValue) {
            DB::table($longTable)->update(['crps_number' => $complete]);

            try {
                $migration->down();
                $this->fail('Rollback must not narrow a column that holds a complete CRPS record.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($longTable, $e->getMessage());
                $this->assertStringContainsString('would be truncated', $e->getMessage());
            }

            foreach ($stored as $table => $original) {
                $column = DB::selectOne('SHOW COLUMNS FROM `'.$table.'` WHERE Field = ?', ['crps_number']);
                $this->assertSame('varchar(30)', $column->Type, $table);
                $this->assertSame('YES', $column->Null, $table);
                $this->assertSame(
                    $table === $longTable ? $complete : $original,
                    DB::table($table)->value('crps_number'),
                    $table
                );
            }

            DB::table($longTable)->update(['crps_number' => $shortValue]);
        }
    }
}
