<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prices for the unified Service system (App\Domain\Service). One row per
 * service type and variant: `queue` has `with_cmr` / `without_cmr`,
 * `insurance` has `kazakhstan` / `russia`, a single-price service has one
 * `default` row. Replaces the legacy `service_pricings` table for new
 * requests; that table stays for the old per-service code until it goes.
 *
 * Rows come from Database\Seeders\ServicePriceSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->string('service_type', 32);                  // App\Domain\Service\Enums\ServiceType
            $table->string('variant', 32)->default('default');  // with_cmr, kazakhstan, … or `default`
            $table->json('title');                               // {"uz": "…", "uz_cyrillic": "…", "ru": "…", "en": "…"}
            $table->decimal('price', 12, 2);
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['service_type', 'variant']);
            $table->index(['service_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_prices');
    }
};
