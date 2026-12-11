<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a service record touched: for a repair, which unit and what was
     * done to it ("brakes — pads replaced"); for a tire change, which wheel
     * got which tire.
     */
    public function up(): void
    {
        Schema::create('vehicle_service_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_service_record_id')->constrained('vehicle_service_records')->cascadeOnDelete();

            // Repairs: ServiceComponent + ServiceAction, the part and its price.
            $table->string('component', 30)->nullable();
            $table->string('action', 20)->nullable();
            $table->string('part_name', 150)->nullable();
            $table->decimal('cost', 14, 2)->nullable();

            // Tires: axle counted from the front (1 = steer axle), side, and
            // outer/inner on twin wheels. Side `spare` = the spare wheel.
            $table->unsignedTinyInteger('axle')->nullable();
            $table->string('side', 10)->nullable();
            $table->string('place', 10)->nullable();
            $table->string('tire_brand', 60)->nullable();
            $table->string('tire_size', 30)->nullable();
            $table->boolean('is_new')->nullable();

            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_service_items');
    }
};
