<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CR-020 — red čekanja za isticanje, odvojen od featured i od moderatorskog predloga.
 * Aditivna tabela. Postojeći redovi ostaju bez reda čekanja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cultural_featured_queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_entry_id')
                ->constrained('cultural_event_entries')
                ->cascadeOnDelete();
            $table->timestamp('queued_at');
            $table->foreignId('queued_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique('event_entry_id');
            $table->index('queued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cultural_featured_queue_entries');
    }
};
