<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replaces the legacy polymorphic `service_files` (fileable_id/type)
     * for new Service rows only — a plain `service_id` FK is enough since
     * this table now serves exactly one model (services-redesign.md §2.2).
     * `status` is a plain string (not a native DB enum), matching this
     * project's established convention of string columns + a PHP backed
     * enum cast, rather than the raw `enum()` column the original proposal
     * sketched.
     */
    public function up(): void
    {
        Schema::create('service_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

            $table->string('document_type'); // ServiceType::documentTypes()
            $table->string('file_name');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->string('extension')->nullable();
            $table->string('status')->default('pending'); // pending | approved | rejected

            $table->timestamps();

            $table->index(['service_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_documents');
    }
};
