<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_fuel_systems', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->string('fuel_type')->nullable();
            $table->smallInteger('tank_capacity_l')->nullable();
            $table->boolean('adblue_present')->default(false);
            $table->boolean('adblue_system_original')->nullable();
            $table->boolean('dpf_original')->nullable();
            $table->boolean('dpf_serviced_or_replaced')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_fuel_systems');
    }
};
