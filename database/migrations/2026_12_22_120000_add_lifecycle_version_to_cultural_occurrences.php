<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CR-010 — verzija lifecycle akcije Održavanja.
 * Aditivna kolona; postojeći redovi dobijaju 0. Bez brisanja i prepisivanja podataka.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cultural_occurrences', function (Blueprint $table) {
            $table->unsignedBigInteger('lifecycle_version')->default(0)->after('cancellation_reason');
        });
    }

    public function down(): void
    {
        Schema::table('cultural_occurrences', function (Blueprint $table) {
            $table->dropColumn('lifecycle_version');
        });
    }
};
