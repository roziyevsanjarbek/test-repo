<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_offers', function (Blueprint $table) {
            $table->id();

            // Egasi — driver, carrier yoki organization (polymorphic)
            $table->morphs('postable'); // postable_id, postable_type

            // Qayerdan
            $table->unsignedMediumInteger('from_country_id');
            $table->unsignedMediumInteger('from_state_id')->nullable();
            $table->unsignedMediumInteger('from_city_id');

            // Qayerga
            $table->unsignedMediumInteger('to_country_id');
            $table->unsignedMediumInteger('to_state_id')->nullable();
            $table->unsignedMediumInteger('to_city_id');

            // Mashina imkoniyatlari
            $table->decimal('capacity_weight', 8, 2)->nullable(); // necha tonna ko'tara oladi
            $table->decimal('capacity_volume', 8, 2)->nullable(); // hajmi (m3)
            $table->foreignId('transport_type_id')
                ->constrained('transport_types')
                ->cascadeOnDelete();

            // Bo'shash sanasi
            $table->date('available_date');

            // Holat
            $table->boolean('has_partial_cargo')->default(false); // qo'shimcha yuk oldimi
            $table->text('additional_info')->nullable();

            // Narx
            $table->decimal('price', 12, 2)->nullable();
            $table->foreignId('currency_id')->nullable()->constrained('currencies');
            $table->decimal('advance_amount', 12, 2)->nullable();
            $table->enum('payment_type', ['cash', 'card', 'transfer'])->nullable();

            // Status
            $table->enum('status', ['active', 'matched', 'cancelled', 'expired'])->default('active');

            $table->timestamps();
            $table->softDeletes();

            // Indexlar
            $table->index(['from_city_id', 'to_city_id']);
            $table->index(['status', 'available_date']);
            $table->index('available_date');

            // Foreign keys — geo
            $table->foreign('from_country_id')->references('id')->on('countries')->restrictOnDelete();
            $table->foreign('from_state_id')->references('id')->on('states')->nullOnDelete();
            $table->foreign('from_city_id')->references('id')->on('cities')->restrictOnDelete();

            $table->foreign('to_country_id')->references('id')->on('countries')->restrictOnDelete();
            $table->foreign('to_state_id')->references('id')->on('states')->nullOnDelete();
            $table->foreign('to_city_id')->references('id')->on('cities')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_offers');
    }
};
