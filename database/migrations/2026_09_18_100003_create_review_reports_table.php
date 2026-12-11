<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A complaint that a review is unfair, false or abusive. Anyone who is a
     * party to the review can file one (the reviewee above all), an admin
     * resolves it, and the resolution is what flips `reviews.is_visible`.
     *
     * Kept as its own table rather than a flag on the review: one review can
     * be reported by more than one party, and each report carries its own
     * reason, reporter and outcome.
     */
    public function up(): void
    {
        Schema::create('review_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
            $table->morphs('reporter'); // driver|carrier

            $table->string('reason', 50); // App\Domain\Review\Enums\ReviewReportReason
            $table->text('details')->nullable();

            $table->string('status', 20)->default('pending'); // App\Domain\Review\Enums\ReviewReportStatus
            $table->foreignId('resolved_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();

            $table->timestamps();

            // One open complaint per reporter per review — re-reporting the
            // same review is a duplicate, not a second grievance.
            $table->unique(['review_id', 'reporter_type', 'reporter_id'], 'review_report_unique_per_reporter');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_reports');
    }
};
