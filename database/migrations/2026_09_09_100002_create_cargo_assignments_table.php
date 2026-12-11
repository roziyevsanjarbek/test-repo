<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A trip: Carrier + Driver + Vehicle running one of the Carrier's one-off
     * trip jobs (`cargo_trip_job_id`, added in 2026_09_17_090004 once
     * `cargo_trip_jobs` exists). First-class, historical — a driver change
     * closes the current row and inserts a new one, never overwrites.
     */
    public function up(): void
    {
        Schema::create('cargo_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();

            $table->string('status')->default('assigned'); // App\Domain\Cargo\Enums\CargoAssignmentStatus

            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_assignments');
    }
};
