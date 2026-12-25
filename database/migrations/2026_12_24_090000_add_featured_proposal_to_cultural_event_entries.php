<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CR-008 — moderatorski predlog isticanja, odvojen od stvarnog featured.
 * Aditivne kolone; postojeći redovi ostaju bez predloga. featured se ne dira.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cultural_event_entries', function (Blueprint $table) {
            $table->string('featured_proposal_status', 32)->nullable()->after('featured');
            $table->boolean('featured_proposal_desired')->nullable()->after('featured_proposal_status');
            $table->foreignId('featured_proposed_by')->nullable()->after('featured_proposal_desired')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('featured_proposed_at')->nullable()->after('featured_proposed_by');
            $table->foreignId('featured_decision_by')->nullable()->after('featured_proposed_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('featured_decision_at')->nullable()->after('featured_decision_by');
            $table->index('featured_proposal_status');
        });
    }

    public function down(): void
    {
        Schema::table('cultural_event_entries', function (Blueprint $table) {
            $table->dropIndex(['featured_proposal_status']);
            $table->dropConstrainedForeignId('featured_decision_by');
            $table->dropConstrainedForeignId('featured_proposed_by');
            $table->dropColumn([
                'featured_proposal_status',
                'featured_proposal_desired',
                'featured_proposed_at',
                'featured_decision_at',
            ]);
        });
    }
};
