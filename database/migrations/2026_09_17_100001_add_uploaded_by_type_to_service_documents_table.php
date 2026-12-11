<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Distinguishes documents the driver uploaded (request documents,
     * payment receipt) from the final document an admin uploads when
     * approving the service (services-redesign.md follow-up).
     */
    public function up(): void
    {
        Schema::table('service_documents', function (Blueprint $table) {
            $table->string('uploaded_by_type')->default('driver')->after('document_type'); // driver | admin
        });
    }

    public function down(): void
    {
        Schema::table('service_documents', function (Blueprint $table) {
            $table->dropColumn('uploaded_by_type');
        });
    }
};
