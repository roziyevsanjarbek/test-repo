<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 4: IziCarrier's own copy of the drivers it deals with
 * (internal-api.md D1/D2), kept up to date by IziDriver's driver.updated /
 * driver.deleted events and filled once by `php artisan driver-profiles:sync`.
 * DriverProfile reads it when DRIVER_PROFILES=snapshot.
 *
 * `id` is the IziDriver driver id, not an auto-increment. created_at /
 * updated_at / deleted_at are the driver's own; `version_at` (UTC, µs) is the
 * time of the newest event applied, so an older event that arrives late
 * changes nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('driver_profiles')) {
            return;
        }

        Schema::create('driver_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('fio')->nullable();
            $table->string('phone_number')->nullable()->index();
            $table->string('number')->nullable();
            $table->string('language')->nullable();
            $table->string('is_verified')->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->json('avatar_file')->nullable(); // {url, mime_type, size, path, disk}
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->dateTime('version_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_profiles');
    }
};
