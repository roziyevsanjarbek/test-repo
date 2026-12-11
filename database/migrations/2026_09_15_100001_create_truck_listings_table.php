<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seller is polymorphic (seller_id/seller_type) because a listing can be
     * posted by a Driver or Carrier — the same
     * polymorphic owner pattern used across the project.
     * Admin is intentionally excluded (not a seller, moderation only).
     */
    public function up(): void
    {
        Schema::create('truck_listings', function (Blueprint $table) {
            $table->id();
            $table->morphs('seller'); // seller_id, seller_type

            $table->foreignId('transport_type_id')->constrained();
            $table->string('brand', 60);
            $table->string('model', 100);
            $table->smallInteger('year_manufactured');
            $table->smallInteger('year_commissioned')->nullable();
            $table->string('vin', 17)->nullable();
            $table->boolean('vin_verified')->default(false);
            $table->string('plate_number', 20)->nullable();
            $table->boolean('plate_hidden')->default(true);

            $table->unsignedMediumInteger('country_id');
            $table->unsignedMediumInteger('state_id')->nullable();
            $table->unsignedMediumInteger('city_id');

            $table->decimal('price', 14, 2);
            $table->foreignId('currency_id')->constrained();
            $table->string('price_type')->default('kelishiladi');
            $table->boolean('barter_allowed')->default(false);
            $table->boolean('credit_allowed')->default(false);
            $table->boolean('installment_allowed')->default(false);
            $table->string('contact_phone', 20);

            $table->unsignedInteger('mileage_km');
            $table->string('mileage_status')->default('aniqlanmagan');
            $table->unsignedInteger('mileage_at_last_service')->nullable();
            $table->string('service_history_exists')->default('bilmayman');

            $table->string('engine_condition_quick')->nullable();
            $table->string('transmission_condition_quick')->nullable();
            $table->string('tires_condition_quick')->nullable();
            $table->string('had_accident_quick')->default('bilmayman');

            $table->string('status')->default('qoralama');
            $table->string('rejection_reason', 500)->nullable();
            $table->unsignedTinyInteger('completeness_percent')->default(0);
            $table->unsignedTinyInteger('trust_score')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['transport_type_id', 'brand', 'state_id', 'price']);
            $table->index(['status', 'published_at']);

            $table->foreign('country_id')->references('id')->on('countries')->restrictOnDelete();
            $table->foreign('state_id')->references('id')->on('states')->nullOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_listings');
    }
};
