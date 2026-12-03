<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a nullable original CRPS registration text beside the normalized
 * eight-digit number. Existing rows stay NULL and keep their current
 * crps_number. No suffixes are reconstructed.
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
            if (Schema::hasColumn($tableName, 'crps_number_original')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->string('crps_number_original', 30)->nullable()->after('crps_number');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasColumn($tableName, 'crps_number_original')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('crps_number_original');
            });
        }
    }
};
