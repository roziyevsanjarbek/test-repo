<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Support\CarrierDriverAccess;
use App\Domain\Employee\Models\Employee;
use App\Http\Controllers\Controller;
use App\Http\Resources\Carrier\DriverProfileResource;
use App\Http\Resources\Employee\EmployeeResource;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class DriverHistoryController extends Controller
{
    /**
     * A driver's employment history across carriers — where they worked, for
     * how long, how and why it ended, and what that carrier said about them.
     *
     * Only open to a carrier the driver has a link with: an applicant to one of
     * its vacancies or one-off trips, or a current/former employee.
     */
    public function index(int $driverId): JsonResponse
    {
        $carrier = auth('carrier')->user();
        $driver = DriverProfile::findOrFetch((int) $driverId)?->load('avatar');

        if (! $driver || ! app(CarrierDriverAccess::class)->allows($carrier->id, $driverId)) {
            return $this->error('Driver not found.', 404);
        }

        $history = Employee::query()
            ->withTrashed()
            ->where('driver_id', $driver->id)
            ->with(['carrier.logo'])
            ->orderBy('started_at')
            ->orderBy('created_at')
            ->get();

        // The review each employer left on that employment (if any).
        $reviews = Review::query()
            ->where('reviewable_type', (new Employee)->getMorphClass())
            ->whereIn('reviewable_id', $history->pluck('id'))
            ->where('reviewee_type', $driver->getMorphClass())
            ->where('reviewee_id', $driver->id)
            ->where('is_visible', true)
            ->get()
            ->keyBy('reviewable_id');

        return $this->success([
            'driver' => new DriverProfileResource($driver),
            'employment_history' => EmployeeResource::collection($history),
            'employment_reviews' => $history
                ->filter(fn (Employee $employee) => $reviews->has($employee->id))
                ->map(fn (Employee $employee) => [
                    'employee_id' => $employee->id,
                    'rating' => (int) $reviews[$employee->id]->rating,
                    'comment' => $reviews[$employee->id]->comment,
                    'created_at' => $reviews[$employee->id]->created_at?->format('Y-m-d H:i:s'),
                ])
                ->values(),
            'total_employments' => $history->count(),
        ]);
    }
}
