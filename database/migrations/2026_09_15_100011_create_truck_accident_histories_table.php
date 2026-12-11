<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_accident_histories', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->string('had_accident')->default('bilmayman');
            $table->string('part_affected', 150)->nullable();
            $table->date('accident_date')->nullable();
            $table->string('severity')->nullable();
            $table->boolean('frame_damaged')->nullable();
            $table->boolean('cabin_replaced')->nullable();
            $table->boolean('airbag_deployed')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_accident_histories');
    }
};
