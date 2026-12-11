<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vacancy_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->timestamp('status_changed_at')->nullable();
            $table->text('message')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('applied_at')->nullable();

            $table->timestamp('interview_at')->nullable();
            $table->string('interview_format')->nullable();
            $table->string('interview_address')->nullable();
            $table->text('interview_note')->nullable();

            $table->decimal('offer_salary', 15, 2)->nullable();
            $table->string('offer_currency', 3)->nullable();
            $table->string('offer_pay_period')->nullable();
            $table->date('offer_start_date')->nullable();
            $table->timestamp('offer_expires_at')->nullable();
            $table->text('offer_note')->nullable();
            $table->timestamp('offer_responded_at')->nullable();

            $table->timestamps();
            $table->unique(['vacancy_id', 'driver_id']);
            $table->index(['vacancy_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_applications');
    }
};
