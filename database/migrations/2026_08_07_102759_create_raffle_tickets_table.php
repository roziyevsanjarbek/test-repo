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
        Schema::create('raffle_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_declaration_id')
                ->constrained('trip_declarations')
                ->restrictOnDelete();
            $table->foreignId('driver_id')
                ->constrained('drivers')
                ->restrictOnDelete();
            $table->foreignId('raffle_period_id')
                ->constrained('raffle_periods')
                ->restrictOnDelete();
            $table->string('ticket_code')->unique();
            $table->boolean('is_winner')->default(false);
            $table->timestamp('won_at')->nullable();
            $table->foreignId('drawn_by')->nullable()
            ->constrained('admins')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('driver_id');
            $table->index(['is_winner', 'raffle_period_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raffle_tickets');
    }
};
