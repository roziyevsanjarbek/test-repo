<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_axle_details', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->string('axle_type', 60)->nullable();
            $table->string('reductor_type', 60)->nullable();
            $table->string('ratio', 20)->nullable();
            $table->date('oil_change_date')->nullable();
            $table->string('was_repaired')->default('bilmayman');
            $table->string('condition_rating')->nullable();
            $table->boolean('oil_leak')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_axle_details');
    }
};
