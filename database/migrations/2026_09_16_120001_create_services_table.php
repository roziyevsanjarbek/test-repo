<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New, additive table for the unified "services" architecture
     * (docs/architecture/services-redesign.md) — replaces the 7 legacy
     * tables (queues, kazepi_requests, uzepis, russia_queues, insurances,
     * guarantees, bakat_kazavtajuli_services) for NEW requests only. The
     * legacy tables are left completely untouched, no data is migrated.
     */
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();

            $table->string('type'); // App\Domain\Service\Enums\ServiceType
            $table->string('status')->default('pending_review'); // App\Domain\Service\Enums\ServiceStatus

            $table->string('border_name')->nullable();
            $table->date('service_date')->nullable();
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();

            $table->decimal('price', 12, 2)->nullable();
            // Copied with the price from service_prices; null on requests made
            // before prices carried a currency (those were UZS).
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();

            // Type-specific fields that don't warrant their own column
            // (has_cmr, customs_border_name, country, insurance_type,
            // duration, ...) — see services-redesign.md §2.1.
            $table->json('details')->nullable();

            $table->string('rejection_reason')->nullable();

            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['driver_id', 'type']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
