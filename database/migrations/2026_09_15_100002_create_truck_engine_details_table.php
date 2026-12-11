<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_engine_details', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->decimal('volume_l', 3, 1)->nullable();
            $table->string('engine_code', 50)->nullable();
            $table->smallInteger('horsepower')->nullable();
            $table->string('fuel_type')->nullable();
            $table->string('euro_standard', 10)->nullable();
            $table->unsignedInteger('engine_mileage_km')->nullable();
            $table->string('capital_repair_done')->default('bilmayman');
            $table->unsignedInteger('capital_repair_km')->nullable();
            $table->date('capital_repair_date')->nullable();
            $table->string('turbo_status')->nullable();
            $table->string('oil_consumption_note', 200)->nullable();
            $table->unsignedInteger('oil_change_mileage')->nullable();
            $table->date('oil_change_date')->nullable();
            $table->string('condition_rating')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_engine_details');
    }
};
