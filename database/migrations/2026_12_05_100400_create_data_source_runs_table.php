<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 7a: each refresh of an outside data source (border
 * queues, TransPark, OpenStreetMap fuel stations, the EGS/Zanjeer CRM) that
 * standalone IziCarrier runs — when, by whom, how it ended
 * (project-split-plan.md §11, section 9).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_source_runs')) {
            return;
        }

        Schema::create('data_source_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('status', 16); // running | succeeded | failed
            $table->unsignedBigInteger('carrier_admin_id')->nullable();
            $table->string('admin_name')->nullable();
            $table->text('message')->nullable();
            $table->json('stats')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->index(['source', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_source_runs');
    }
};
