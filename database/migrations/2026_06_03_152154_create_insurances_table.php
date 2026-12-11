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
        Schema::create('insurances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->onDelete('cascade');
            $table->enum('country',['Russia', 'Kazakhstan']);
            $table->enum('insurance_type', [
                'limited',
                'unlimited',
            ]);
            $table->string('duration');
            $table->string('price');
            $table->enum('status', [
                'pending_review',
                'approved',
                'rejected',
                'cancelled',
                'payment_uploaded',
                'payment_approved',
                'payment_rejected',
                'waiting_payment',
            ])->default('pending_review');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insurances');
    }
};
