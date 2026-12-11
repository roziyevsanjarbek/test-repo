<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 7a: IziCarrier's own settings, edited in its admin
 * panel (project-split-plan.md §11, section 10) — landing contacts, store
 * links, the carriers' privacy policy. One JSON value per key.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('carrier_settings')) {
            return;
        }

        Schema::create('carrier_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->json('value')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable(); // carrier_admins.id
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_settings');
    }
};
