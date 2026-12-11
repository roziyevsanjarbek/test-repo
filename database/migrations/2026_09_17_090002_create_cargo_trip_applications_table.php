<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A Driver's application to a CargoTripJob — the one-trip counterpart of
     * CargoOffer (which is Cargo <-> Driver/Carrier for the whole delivery).
     */
    public function up(): void
    {
        Schema::create('cargo_trip_applications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cargo_trip_job_id')->constrained('cargo_trip_jobs')->cascadeOnDelete();
            // restrictOnDelete: MySQL refuses CASCADE/SET NULL on a column
            // that a generated column (pending_marker) depends on.
            $table->foreignId('driver_id')->constrained('drivers')->restrictOnDelete();

            $table->string('status')->default('pending'); // App\Domain\Cargo\Enums\CargoTripApplicationStatus
            $table->text('message')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamp('responded_at')->nullable();

            $table->timestamps();

            /**
             * At most one *pending* application per (job, driver) — a driver
             * may re-apply after withdrawing/being rejected, so this can't be
             * a plain unique(job_id, driver_id); NULL (non-pending rows) are
             * never unique-constrained by MySQL, only the pending marker is.
             */
            $table->unsignedBigInteger('pending_marker')
                ->storedAs("CASE WHEN status = 'pending' THEN driver_id ELSE NULL END");
            $table->unique(['cargo_trip_job_id', 'pending_marker']);

            $table->index(['driver_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_trip_applications');
    }
};
