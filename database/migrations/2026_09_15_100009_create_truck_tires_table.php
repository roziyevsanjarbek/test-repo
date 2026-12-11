<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_tires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('position');
            $table->string('brand', 60)->nullable();
            $table->string('size', 30)->nullable();
            $table->smallInteger('tread_percent')->nullable();
            $table->boolean('is_new')->default(false);
            $table->smallInteger('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_tires');
    }
};
