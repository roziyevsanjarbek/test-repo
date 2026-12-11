<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The generic `attachments` row attached to THIS row (attachable_id/
     * attachable_type, morphOne — same pattern as truck_listing_media, see
     * that migration's docblock) is the ORIGINAL (unredacted) file —
     * buyer-facing API must never expose it. `file_url_redacted` is a
     * separately generated derivative (passport/INN/address blurred) and is
     * the only field ever returned to a buyer, gated by is_redacted=true.
     * See docs/architecture/truck-marketplace.md §2.4.
     */
    public function up(): void
    {
        Schema::create('truck_listing_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type');
            $table->string('file_url_redacted')->nullable();
            $table->boolean('is_redacted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_listing_documents');
    }
};
