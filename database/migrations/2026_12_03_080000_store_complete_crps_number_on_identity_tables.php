<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stores the complete CRPS registration text in crps_number.
 * Replaces the unmerged crps_number_original migration. Existing eight-digit
 * values are left unchanged and no change numbers are reconstructed.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = [
        'physical_person_identities',
        'legal_entity_identities',
        'foreign_branch_identities',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (Schema::hasColumn($tableName, 'crps_number_original')) {
                $hasStoredOriginal = DB::table($tableName)
                    ->whereNotNull('crps_number_original')
                    ->exists();
                if ($hasStoredOriginal) {
                    throw new RuntimeException(
                        'Cannot remove '.$tableName.'.crps_number_original because it contains data.'
                    );
                }

                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('crps_number_original');
                });
            }

            if (! Schema::hasColumn($tableName, 'crps_number')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->string('crps_number', 30)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'crps_number')) {
                continue;
            }

            $wouldTruncate = DB::table($tableName)
                ->whereNotNull('crps_number')
                ->whereRaw('CHAR_LENGTH(crps_number) > 8')
                ->exists();
            if ($wouldTruncate) {
                throw new RuntimeException(
                    'Cannot narrow '.$tableName.'.crps_number to CHAR(8) because a complete CRPS record would be truncated.'
                );
            }
        }

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'crps_number')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->char('crps_number', 8)->nullable()->change();
            });
        }
    }
};
