<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A carrier's service log: one row per oil change, tire change, repair,
     * inspection or other job on one of its vehicles. Receipts and photos
     * hang off it as `attachments` (attachable = vehicle_service_record).
     */
    public function up(): void
    {
        Schema::create('vehicle_service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->cascadeOnDelete();

            // oil_change | tire_change | repair | inspection | other (ServiceType)
            $table->string('type', 20);

            // The day of the job; for a repair, the day the vehicle went in.
            $table->date('performed_at');
            // Repairs only: the day it came out. Empty = still in repair.
            $table->date('completed_at')->nullable();

            $table->unsignedInteger('mileage_km')->nullable();
            $table->string('service_place', 150)->nullable();

            $table->decimal('cost', 14, 2)->nullable();
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();

            // When the same job is due again (oil, tires, inspection) — whichever comes first.
            $table->unsignedInteger('next_due_km')->nullable();
            $table->date('next_due_date')->nullable();

            // Type-specific facts, e.g. oil: {oil_brand, viscosity, liters, filters[]}.
            $table->json('details')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['vehicle_id', 'type', 'performed_at']);
            $table->index(['carrier_id', 'type']);
            $table->index(['carrier_id', 'next_due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_service_records');
    }
};
