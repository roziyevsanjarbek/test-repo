<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trip_declarations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')
                ->constrained('drivers')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->unsignedMediumInteger('from_country_id');
            $table->unsignedMediumInteger('from_city_id');

            $table->unsignedMediumInteger('to_country_id');
            $table->unsignedMediumInteger('to_city_id');

            $table->string('plate_number');
            $table->string('trailer_number')->nullable();

            $table->foreignId('transport_type_id')
                ->constrained('transport_types')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('cmr_file_path');
            $table->timestamp('unloading_date');

            $table->string('status')->default('pending');
            $table->text('rejection_reason')->nullable();

            $table->foreignId('reviewed_by')->nullable()
                ->constrained('admins')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->foreign('from_country_id')
                ->references('id')
                ->on('countries')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreign('from_city_id')
                ->references('id')
                ->on('cities')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreign('to_country_id')
                ->references('id')
                ->on('countries')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreign('to_city_id')
                ->references('id')
                ->on('cities')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->index(['status']);
            $table->index(['to_city_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trip_declarations');
    }
};
