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
        Schema::create('uzepis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->string('border_name')->nullable();
            $table->string('customs_border_name')->nullable();
            $table->date('date')->nullable();
            $table->string('price');
            $table->enum('status', [
                'pending_review',
                'waiting_payment',
                'payment_uploaded',
                'payment_approved',
                'approved',
                'rejected',
                'cancelled',
            ])->default('pending_review');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uzepis');
    }
};
