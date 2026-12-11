<?php

use App\Domain\Driver\Enums\VehicleRentalStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_rentals', function (Blueprint $table) {
            
            $table->id();
            /*
             * Машина
             */
            $table->foreignId('vehicle_id')
                ->constrained('vehicles')
                ->cascadeOnDelete();
            /*
             * Водитель, которому сдали машину
             */
            $table->foreignId('driver_id')
                ->constrained('drivers')
                ->cascadeOnDelete();
            /*
             * Период аренды
             */
            $table->date('started_at');

            $table->date('ended_at')
                ->nullable();
            /*
             * Статус аренды
             */
            $table->string('status')
                ->default(VehicleRentalStatus::ACTIVE->value);

            $table->text('notes')
                ->nullable();

            $table->timestamps();

            /*
             * Индексы
             */
            $table->index([
                'vehicle_id',
                'status',
            ]);

            $table->index([
                'driver_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_rentals');
    }
};