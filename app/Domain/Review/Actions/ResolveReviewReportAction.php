<?php

namespace App\Domain\Review\Actions;

use App\Domain\Review\Enums\ReviewReportStatus;
use App\Domain\Review\Models\ReviewReport;
use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * An admin's verdict on a complaint. Upholding it hides the review, which
 * also drops it out of the reviewee's rating average — ReviewObserver
 * recomputes the cache off the save below. Dismissing leaves the review
 * exactly as it stands.
 */
class ResolveReviewReportAction
{
    public function execute(ReviewReport $report, Model $admin, ReviewReportStatus $decision, ?string $note = null): ReviewReport
    {
        if ($report->status->isResolved()) {
            throw new ApiException('response.review.report_already_resolved', [], 422);
        }

        if (! $decision->isResolved()) {
            throw new ApiException('response.review.report_needs_a_decision', [], 422);
        }

        return DB::transaction(function () use ($report, $admin, $decision, $note) {
            $report->forceFill([
                'status' => $decision,
                'resolved_by' => $admin->getKey(),
                ...ReviewReport::resolverType($admin),
                'resolved_at' => now(),
                'resolution_note' => $note,
            ])->save();

            if ($decision === ReviewReportStatus::UPHELD) {
                $report->review?->forceFill(['is_visible' => false])->save();
            }

            return $report->refresh();
        });
    }
}
