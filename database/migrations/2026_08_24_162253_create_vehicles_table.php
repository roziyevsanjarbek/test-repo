<?php

use App\Domain\Driver\Enums\VehicleStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id('id');

            /*
             * Перевозчик, которому принадлежит машина
             */
            $table->foreignId('carrier_id')
                ->constrained('carriers')
                ->cascadeOnDelete();

            /*
             * Тип транспорта:
             * DAF, MAN, Mercedes, Sprinter и т.д.
             */
            $table->foreignId('transport_type_id')
                ->constrained('transport_types')
                ->restrictOnDelete();

            /*
             * Основная информация о машине
             */
            $table->string('plate_number')->unique();

            $table->string('vin')
                ->nullable()
                ->unique();

            $table->string('brand')
                ->nullable();

            $table->string('model')
                ->nullable();

            $table->unsignedSmallInteger('year')
                ->nullable();

            /*
             * Текущий пробег
             */
            $table->decimal('mileage', 12, 2)
                ->nullable();

            /*
             * Технический/рабочий статус машины
             */
            $table->string('status')
                ->default(VehicleStatus::ACTIVE->value);

            /*
             * Можно ли сейчас сдавать машину водителю
             */
            $table->boolean('is_available')
                ->default(true);

            $table->text('notes')
                ->nullable();

            $table->timestamps();
            $table->softDeletes();

            /*
             * Для быстрых выборок
             */
            $table->index('carrier_id');
            $table->index('transport_type_id');
            $table->index('status');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};