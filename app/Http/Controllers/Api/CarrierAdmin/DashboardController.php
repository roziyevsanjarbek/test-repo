<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Review\Enums\ReviewReportStatus;
use App\Domain\Review\Models\ReviewReport;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Support\Split\Standalone;
use Illuminate\Http\JsonResponse;

/** Section 1: the panel's front page — carriers by status, what waits for moderation, who signed up last. */
class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $byStatus = Carrier::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $statuses = [Carrier::STATUS_PENDING, Carrier::STATUS_APPROVED, Carrier::STATUS_REJECTED];

        return $this->success([
            'standalone' => Standalone::active(),
            'carriers' => [
                ...array_combine($statuses, array_map(fn ($status) => (int) ($byStatus[$status] ?? 0), $statuses)),
                'total' => (int) $byStatus->sum(),
            ],
            'moderation' => [
                'truck_listings' => TruckListing::query()->where('status', ListingStatus::IN_MODERATION)->count(),
                'review_reports' => ReviewReport::query()->aboutCarriers()->where('status', ReviewReportStatus::PENDING)->count(),
            ],
            // Support tickets nobody has answered yet; connected, IziDriver's admins answer them.
            'unanswered_support' => Standalone::active() ? Conversation::query()->unclaimedSupport()->count() : null,
            'latest_carriers' => Carrier::query()
                ->latest('id')
                ->limit(5)
                ->get(['id', 'company_name', 'status', 'created_at'])
                ->map(fn (Carrier $carrier) => [
                    'id' => $carrier->id,
                    'company_name' => $carrier->company_name,
                    'status' => $carrier->status,
                    'created_at' => $carrier->created_at?->format('Y-m-d H:i:s'),
                ]),
        ]);
    }
}
