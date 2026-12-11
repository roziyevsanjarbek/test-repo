<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Timeline of a vacancy application: one row per status change, written
     * by the carrier or the driver who made it.
     */
    public function up(): void
    {
        Schema::create('vacancy_application_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_application_id')->constrained()->cascadeOnDelete();

            $table->string('from_status')->nullable();
            $table->string('to_status');

            $table->nullableMorphs('actor');
            $table->text('note')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // the generated name exceeds MySQL's 64-character limit
            $table->index(['vacancy_application_id', 'created_at'], 'vacancy_app_events_app_id_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_application_events');
    }
};
