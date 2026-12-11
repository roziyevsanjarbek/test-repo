<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_transmission_details', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->string('transmission_type')->nullable();
            $table->smallInteger('gear_count')->nullable();
            $table->string('model', 100)->nullable();
            $table->string('was_repaired')->default('bilmayman');
            $table->string('clutch_replaced')->default('bilmayman');
            $table->date('clutch_replaced_date')->nullable();
            $table->string('condition_rating')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_transmission_details');
    }
};
