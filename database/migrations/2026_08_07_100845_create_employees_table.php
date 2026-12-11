<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carrier_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('driver_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('vacancy_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('vacancy_application_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('employee_number')->nullable()->unique();

            $table->string('status')->default('active');
            // active
            // paused
            // ended

            $table->string('source')->default('manual');
            // manual
            // vacancy
            // import
            // referral

            $table->string('position')->nullable();
            $table->string('employment_type')->nullable();

            $table->decimal('salary', 15, 2)->nullable();
            $table->string('salary_currency', 3)->nullable();
            $table->string('pay_period')->nullable();
            // monthly
            // weekly
            // daily
            // hourly

            $table->date('started_at')->nullable();
            $table->date('ended_at')->nullable();

            $table->string('termination_type')->nullable();
            // resigned
            // fired
            // contract_expired
            // mutual_agreement
            // other

            $table->text('termination_reason')->nullable();
            $table->text('notes')->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['carrier_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index(['started_at']);
            $table->index(['ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};

