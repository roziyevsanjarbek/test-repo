<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail — the real fix for the legacy bug where
     * every one of the 7 services' `->histories()->update(...)` calls
     * overwrites the single history row in place instead of inserting a
     * new one (verified across 37+ call sites, see
     * docs/architecture/services-redesign.md §1.4 and §2.3). This table
     * must only ever be INSERTed into — enforced by having a single
     * RecordServiceStatusChangeAction be the only writer (a later step),
     * not by anything in the schema itself. No `updated_at` — a row is
     * never modified after creation.
     */
    public function up(): void
    {
        Schema::create('service_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

            $table->string('from_status')->nullable(); // null on the first row
            $table->string('to_status');
            $table->text('comment')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index('service_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_status_histories');
    }
};
