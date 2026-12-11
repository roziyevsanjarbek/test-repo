<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_brake_systems', function (Blueprint $table) {
            $table->foreignId('truck_listing_id')->primary()->constrained()->cascadeOnDelete();

            $table->boolean('has_abs')->nullable();
            $table->boolean('has_ebs')->nullable();
            $table->string('compressor_status')->nullable();
            $table->string('air_system_status')->nullable();
            $table->boolean('air_leak')->default(false);
            $table->string('pads_status')->nullable();
            $table->string('discs_or_drums_status')->nullable();
            $table->string('overall_condition')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_brake_systems');
    }
};
