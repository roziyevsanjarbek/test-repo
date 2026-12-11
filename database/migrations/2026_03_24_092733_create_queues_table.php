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
        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->string('border_name')->nullable();
            $table->date('date')->nullable();
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();
            $table->boolean('has_cmr')->default(false);
            $table->integer('price')->nullable();
            $table->enum('status', [
                'pending_review',   // hammasi yuborilgan, admin kutilyapti
                'waiting_payment',  // admin ruxsat berdi
                'payment_uploaded', // user chek yubordi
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
        Schema::dropIfExists('queues');
    }
};
