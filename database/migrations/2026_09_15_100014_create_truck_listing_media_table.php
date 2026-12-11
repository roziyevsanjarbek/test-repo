<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The actual file (disk/path/mime/size) lives in the generic `attachments`
     * table (App\Domain\Attachments\Models\Attachment), attached to THIS row
     * via attachments.attachable_id/attachable_type — the same morphOne
     * pattern Carrier::logo() already uses (attachments has
     * no nullable "standalone" mode, attachable_* is NOT NULL). This table
     * only adds marketplace-specific metadata (media_type/category/
     * sort_order) on top of that generic file record.
     */
    public function up(): void
    {
        Schema::create('truck_listing_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_listing_id')->constrained()->cascadeOnDelete();
            $table->string('media_type');
            $table->string('category');
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['truck_listing_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_listing_media');
    }
};
