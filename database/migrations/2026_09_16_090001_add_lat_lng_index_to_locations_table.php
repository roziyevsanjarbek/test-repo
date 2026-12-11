<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supports the Cargo map/bbox-viewport endpoint's
     * whereBetween(latitude/longitude) + GROUP BY clustering queries
     * (CargoRepository::mapAvailable/mapPublished) — without this, a bbox
     * query scans every location row.
     */
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->index(['latitude', 'longitude'], 'locations_latitude_longitude_index');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropIndex('locations_latitude_longitude_index');
        });
    }
};
