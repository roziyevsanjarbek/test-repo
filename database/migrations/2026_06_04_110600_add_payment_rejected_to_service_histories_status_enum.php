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
        DB::statement("
            ALTER TABLE service_histories
            MODIFY COLUMN status ENUM(
                'pending_review',
                'waiting_payment',
                'payment_uploaded',
                'payment_rejected',
                'payment_approved',
                'approved',
                'rejected',
                'cancelled'
            ) NOT NULL
        ");
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE service_histories
            MODIFY COLUMN status ENUM(
                'pending_review',
                'waiting_payment',
                'payment_uploaded',
                'payment_approved',
                'approved',
                'rejected',
                'cancelled'
            ) NOT NULL
        ");
    }
};
