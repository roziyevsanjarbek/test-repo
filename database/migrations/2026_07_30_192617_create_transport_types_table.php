<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_types', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('name_ru')->nullable();

            $table->string('slug')->unique();

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->decimal('tonnage', 8, 2)->nullable();
            $table->decimal('volume', 8, 2)->nullable();

            $table->decimal('length', 8, 2)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();

            $table->string('image_url')->nullable();

            $table->json('translations')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_types');
    }
};
