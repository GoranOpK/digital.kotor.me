<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CR-012 — konačno odbijanje događaja na odobrenju.
 * Aditivne kolone; postojeći redovi ostaju bez razloga, urednika i vremena odbijanja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cultural_event_entries', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('return_reason');
            $table->foreignId('rejected_by')->nullable()->after('rejection_reason')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
        });
    }

    public function down(): void
    {
        Schema::table('cultural_event_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn([
                'rejection_reason',
                'rejected_at',
            ]);
        });
    }
};
