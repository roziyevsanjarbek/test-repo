<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Three additions to the generic review, all optional so every existing
     * row and every existing caller stays valid:
     *
     * - `categories`: per-aspect scores (punctuality, communication, ...)
     *   alongside the single overall `rating`. JSON rather than columns
     *   because which aspects make sense differs per reviewee type, and a
     *   new aspect must not mean a migration.
     * - `reply`/`replied_at`: the reviewed party's right of response. One
     *   reply per review — a review is not a comment thread.
     * - `is_visible`: an admin's verdict on a reported review. Hidden reviews
     *   stay in the table (the reporter and the author can both still see
     *   what happened) but drop out of public listings and rating averages.
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->json('categories')->nullable()->after('rating');
            $table->text('reply')->nullable()->after('comment');
            $table->dateTime('replied_at')->nullable()->after('reply');
            $table->boolean('is_visible')->default(true)->after('is_anonymous');

            $table->index(['reviewee_type', 'reviewee_id', 'is_visible'], 'reviews_reviewee_visible_index');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_reviewee_visible_index');
            $table->dropColumn(['categories', 'reply', 'replied_at', 'is_visible']);
        });
    }
};
