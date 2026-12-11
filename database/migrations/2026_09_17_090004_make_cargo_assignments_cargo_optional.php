<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every trip (CargoAssignment) belongs to the one-off trip job whose
     * accepted application produced it. Added here rather than in the
     * create migration because `cargo_trip_jobs` is created after
     * `cargo_assignments`. (The file name is historical: it once made the
     * now-removed `cargo_id` optional.)
     */
    public function up(): void
    {
        Schema::table('cargo_assignments', function (Blueprint $table) {
            $table->foreignId('cargo_trip_job_id')->after('id')
                ->constrained('cargo_trip_jobs')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cargo_assignments', function (Blueprint $table) {
            $table->dropForeign(['cargo_trip_job_id']);
            $table->dropColumn('cargo_trip_job_id');
        });
    }
};
