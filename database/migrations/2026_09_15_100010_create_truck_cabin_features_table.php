<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_cabin_features', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->boolean('air_conditioner')->default(false);
            $table->boolean('autonomous_heater')->default(false);
            $table->boolean('heater')->default(false);
            $table->boolean('fridge')->default(false);
            $table->boolean('cruise_control')->default(false);
            $table->boolean('power_windows')->default(false);
            $table->boolean('power_seat')->default(false);
            $table->boolean('multifunction_wheel')->default(false);
            $table->boolean('multimedia')->default(false);
            $table->boolean('sleeping_berth')->default(false);
            $table->string('condition_rating')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_cabin_features');
    }
};
