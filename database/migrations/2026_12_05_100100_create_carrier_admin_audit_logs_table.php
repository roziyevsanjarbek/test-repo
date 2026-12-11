<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 7a: what each IziCarrier admin did and when
 * (project-split-plan.md §11, section 12). The admin's name is kept with the
 * row, so the log still reads after the admin is gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('carrier_admin_audit_logs')) {
            return;
        }

        Schema::create('carrier_admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('carrier_admin_id')->nullable()->index();
            $table->string('admin_name')->nullable();
            $table->string('action', 64)->index(); // e.g. admin.created, role.updated
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_admin_audit_logs');
    }
};
