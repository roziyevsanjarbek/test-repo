<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Files a driver has uploaded one by one (POST driver/services/uploads)
     * but not yet attached to a service request. Creating the request moves
     * each one into `service_documents` and deletes its row here, so this
     * table only ever holds pending uploads — the cleanup command removes
     * the ones nobody attached.
     */
    public function up(): void
    {
        Schema::create('service_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();

            $table->string('disk');
            $table->string('path');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->string('extension')->nullable();
            $table->unsignedBigInteger('size');

            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_uploads');
    }
};
