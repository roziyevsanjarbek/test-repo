<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supports the fuel station map/bbox-viewport endpoint's
     * whereBetween(latitude/longitude) + GROUP BY clustering query
     * (FuelStationRepository::map()) — with ~47k rows a bbox query without
     * this scans the whole table.
     */
    public function up(): void
    {
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->index(['latitude', 'longitude'], 'fuel_stations_latitude_longitude_index');
        });
    }

    public function down(): void
    {
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropIndex('fuel_stations_latitude_longitude_index');
        });
    }
};
