<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carrier_locations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carrier_id')->constrained('carriers')->cascadeOnDelete();

            $table->string('name')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('city')->nullable();
            $table->string('region')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['carrier_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_locations');
    }
};