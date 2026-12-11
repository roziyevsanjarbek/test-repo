<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documents a carrier asks of one applicant. The file itself is a
     * driver_files row, so the driver's own verification documents are
     * never touched by an application.
     */
    public function up(): void
    {
        Schema::create('vacancy_application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_application_id')->constrained()->cascadeOnDelete();

            $table->string('type');
            $table->foreignId('driver_file_id')->nullable()->constrained('driver_files')->nullOnDelete();

            $table->string('status')->default('requested');
            $table->text('comment')->nullable();

            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            // the generated name exceeds MySQL's 64-character limit
            $table->unique(['vacancy_application_id', 'type'], 'vacancy_app_documents_app_id_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_application_documents');
    }
};
