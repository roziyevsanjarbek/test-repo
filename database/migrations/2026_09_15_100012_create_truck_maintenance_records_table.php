<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('part_name', 100);
            $table->string('action_taken', 100);
            $table->date('service_date')->nullable();
            $table->unsignedInteger('mileage_at_service')->nullable();
            $table->timestamps();

            $table->index('truck_listing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_maintenance_records');
    }
};
