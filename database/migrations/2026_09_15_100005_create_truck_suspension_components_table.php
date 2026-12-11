<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_suspension_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('component_type');
            $table->string('condition_rating');
            $table->timestamps();

            $table->unique(['truck_listing_id', 'component_type'], 'truck_suspension_components_listing_component_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_suspension_components');
    }
};
