<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Operational status history of a trip (App\Domain\Cargo\Models\
     * CargoStatusHistory): who reported it (`actor_type`/`actor_id`; driver_id
     * set when the actor is a driver). `cargo_assignment_id` is added in
     * 2026_09_17_090005, once `cargo_assignments` exists.
     */
    public function up(): void
    {
        Schema::create('cargo_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->cascadeOnDelete();

            $table->string('status');

            $table->nullableMorphs('actor');
            $table->dateTime('occurred_at')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_status_logs');
    }
};
