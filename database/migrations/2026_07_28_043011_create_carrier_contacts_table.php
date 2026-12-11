<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carrier_contacts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carrier_location_id')->constrained('carrier_locations')->cascadeOnDelete();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('title')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->index(['carrier_location_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_contacts');
    }
};