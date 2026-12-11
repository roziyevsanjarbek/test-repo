<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Work for one trip": a Carrier looking for a Driver for exactly one
     * trip it found outside the platform, without either side entering the
     * Employee/Vacancy relationship. `cargo_name`/`from_location_id`/.../
     * `unloading_at` describe the trip (required by CreateCargoTripJobAction).
     */
    public function up(): void
    {
        Schema::create('cargo_trip_jobs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carrier_id')->constrained('carriers')->cascadeOnDelete();

            // The trip.
            $table->string('cargo_name')->nullable();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->decimal('weight', 10, 2)->nullable();
            $table->foreignId('transport_type_id')->nullable()->constrained('transport_types')->nullOnDelete();
            $table->timestamp('loading_at')->nullable();
            $table->timestamp('unloading_at')->nullable();

            // The terms.
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->decimal('pay_amount', 12, 2);
            $table->foreignId('pay_currency_id')->constrained('currencies')->restrictOnDelete();
            $table->decimal('advance_amount', 12, 2)->nullable();
            $table->string('payment_terms')->nullable();
            $table->text('requirements')->nullable();

            $table->string('status')->default('draft'); // App\Domain\Cargo\Enums\CargoTripJobStatus

            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('carrier_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_trip_jobs');
    }
};
