<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Truck parking areas synced from an outside directory (for now IRU
     * TRANSPark, `transpark:sync`). Read-only for carriers and drivers.
     */
    public function up(): void
    {
        Schema::create('truck_parkings', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('source_id', 64);

            $table->string('name');
            $table->string('company')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('address')->nullable();
            $table->string('nearest_town')->nullable();
            $table->string('zip', 32)->nullable();
            // Road name/number, e.g. "A3, E28".
            $table->string('road')->nullable();

            // TRANSPark "locks" and "stars", 0-5.
            $table->unsignedTinyInteger('security_level')->nullable();
            $table->unsignedTinyInteger('comfort_level')->nullable();
            // self_assessed | certified (ParkingAssessment)
            $table->string('assessment', 20)->nullable();
            // ParkingService values the parking has, e.g. ["guard","video","cafe"].
            $table->json('services')->nullable();
            $table->unsignedInteger('slots')->nullable();

            // Free text as the owner typed it, e.g. "one hour is free", "36h - 10 €".
            $table->string('tariff_hour')->nullable();
            $table->string('tariff_day')->nullable();
            $table->char('currency', 3)->nullable();

            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            $table->timestamp('details_synced_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_id']);
            $table->index('country_code');
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_parkings');
    }
};
