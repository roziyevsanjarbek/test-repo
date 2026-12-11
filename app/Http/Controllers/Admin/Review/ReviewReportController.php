<?php

namespace App\Http\Controllers\Admin\Review;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Review\Actions\ResolveReviewReportAction;
use App\Domain\Review\Enums\ReviewReportStatus;
use App\Domain\Review\Models\ReviewReport;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewReportResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin moderation queue for review complaints. Upholding one hides the
 * review and so removes it from the reviewee's rating; dismissing leaves
 * everything as it stands.
 */
class ReviewReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reports = $this->reports($request)
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->with(['review.reviewer', 'review.reviewee', 'reporter'])
            ->latest()
            ->paginate((int) ($request->integer('per_page') ?: 20));

        return $this->responsePagination($reports, ReviewReportResource::collection($reports->items()));
    }

    public function show(Request $request, int $reportId): JsonResponse
    {
        $report = $this->reports($request)
            ->with(['review.reviewer', 'review.reviewee', 'reporter'])
            ->findOrFail($reportId);

        return $this->success(new ReviewReportResource($report));
    }

    public function resolve(Request $request, int $reportId, ResolveReviewReportAction $action): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([ReviewReportStatus::UPHELD->value, ReviewReportStatus::DISMISSED->value])],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $report = $action->execute(
            $this->reports($request)->findOrFail($reportId),
            $request->user(),
            ReviewReportStatus::from($data['status']),
            $data['resolution_note'] ?? null,
        );

        if ($request->user()->getMorphClass() === 'carrier_admin') { // the class exists only in IziCarrier
            AuditLog::record('review_report.resolved', $report, ['status' => $data['status']]);
        }

        return $this->success(
            new ReviewReportResource($report->load(['review', 'reporter'])),
            'review.report_resolved'
        );
    }

    /** IziCarrier's own admins see only complaints about reviews a carrier wrote or received. */
    private function reports(Request $request): Builder
    {
        return ReviewReport::query()
            ->when($request->user()?->getMorphClass() === 'carrier_admin', fn ($q) => $q->aboutCarriers());
    }
}
