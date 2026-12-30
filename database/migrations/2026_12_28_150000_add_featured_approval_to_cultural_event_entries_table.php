<?php

use App\Services\CulturalEventDomain\FeaturedApprovalBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CR-020 dopuna — originalna urednička odluka o isticanju.
 * Aditivne kolone. Postojeća CR-020 migracija reda čekanja se ne mijenja.
 *
 * Backfill čuva postojeće odluke na istaknutim, na čekanju, nacrtima i događajima na odobrenju.
 * Ako akter nije pouzdan, featured_approved_by ostaje NULL.
 * Nedostajuće vrijeme koristi dokumentovani rezervni kriterijum iz FeaturedApprovalBackfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cultural_event_entries', function (Blueprint $table) {
            $table->timestamp('featured_approved_at')->nullable()->after('featured');
            $table->foreignId('featured_approved_by')->nullable()->after('featured_approved_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->index('featured_approved_at');
        });

        app(FeaturedApprovalBackfill::class)->run();
    }

    public function down(): void
    {
        Schema::table('cultural_event_entries', function (Blueprint $table) {
            $table->dropIndex(['featured_approved_at']);
            $table->dropConstrainedForeignId('featured_approved_by');
            $table->dropColumn('featured_approved_at');
        });
    }
};
