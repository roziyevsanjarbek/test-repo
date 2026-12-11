<?php

namespace App\Http\Controllers\Api\Driver;

use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Driver\Support\VehicleServiceSummary;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\StoreVehicleRequest;
use App\Http\Requests\Driver\UpdateVehicleRequest;
use App\Http\Resources\Driver\VehicleResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The authenticated carrier's own fleet. Every query is scoped to the
 * carrier; another carrier's vehicle is reported as 404.
 */
class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vehicles = $this->owned()
            ->with([
                'transportType',
                'activeRental.driver.avatar',
            ])
            ->when(
                $request->filled('transport_type_id'),
                fn ($query) => $query->where(
                    'transport_type_id',
                    $request->input('transport_type_id')
                )
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where(
                    'status',
                    $request->input('status')
                )
            )
            ->when(
                $request->filled('is_available'),
                fn ($query) => $query->where(
                    'is_available',
                    filter_var(
                        $request->input('is_available'),
                        FILTER_VALIDATE_BOOLEAN
                    )
                )
            )
            // assigned=1: has a driver right now, assigned=0: free.
            ->when(
                $request->filled('assigned'),
                fn ($query) => filter_var($request->input('assigned'), FILTER_VALIDATE_BOOLEAN)
                    ? $query->whereHas('activeRental')
                    : $query->whereDoesntHave('activeRental')
            )
            // service_due=1: an oil / tire / inspection job is overdue or due soon.
            ->when(
                filter_var($request->input('service_due'), FILTER_VALIDATE_BOOLEAN),
                fn ($query) => $query->whereIn(
                    'id',
                    collect(app(VehicleServiceSummary::class)->attention($request->user('carrier'))['due'])->pluck('vehicle.id')->unique()->values()
                )
            )
            ->when(
                $request->filled('search'),
                function ($query) use ($request) {
                    $search = '%' . $request->input('search') . '%';

                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('plate_number', 'like', $search)
                            ->orWhere('vin', 'like', $search)
                            ->orWhere('brand', 'like', $search)
                            ->orWhere('model', 'like', $search)
                            ->orWhereHas('activeRental.driver', fn ($q) => $q->where('fio', 'like', $search));
                    });
                }
            )
            ->latest()
            ->paginate(
                min($request->integer('per_page', 15), 100)
            )
            ->withQueryString();

        $this->withService($vehicles->getCollection());

        return $this->responsePagination(
            $vehicles,
            VehicleResource::collection($vehicles),
            'Vehicles retrieved successfully.'
        );
    }

    public function store(
        StoreVehicleRequest $request
    ): JsonResponse {
        $vehicle = Vehicle::create([
            ...$request->validated(),
            'carrier_id' => auth()->id(),
        ]);

        $vehicle->load([
            'transportType',
            'activeRental.driver.avatar',
        ]);

        return $this->success(
            new VehicleResource($vehicle),
            'Vehicle created successfully.',
            201
        );
    }

    public function show(
        int $vehicle
    ): JsonResponse {
        $vehicle = $this->ownedOrFail($vehicle);

        $vehicle->load([
            'transportType',
            'activeRental.driver.avatar',
        ]);
        $this->withService(collect([$vehicle]));

        return $this->success(
            new VehicleResource($vehicle),
            'Vehicle retrieved successfully.'
        );
    }

    public function update(
        UpdateVehicleRequest $request,
        int $vehicle
    ): JsonResponse {
        $vehicle = $this->ownedOrFail($vehicle);

        // An open repair in the service log owns the `repair` status; it ends by closing that repair.
        if ($request->validated('status') !== VehicleStatus::REPAIR->value && $vehicle->serviceRecords()->openRepairs()->exists()) {
            throw new ApiException('response.vehicle.repair_open', [], 422);
        }

        $vehicle->update(
            $request->validated()
        );

        $vehicle->load([
            'transportType',
            'activeRental.driver.avatar',
        ]);

        return $this->success(
            new VehicleResource($vehicle),
            'Vehicle updated successfully.'
        );
    }

    public function destroy(
        int $vehicle
    ): JsonResponse {
        $vehicle = $this->ownedOrFail($vehicle);

        // A vehicle a driver is using is released first, never deleted from under him.
        if ($vehicle->activeRental()->exists()) {
            throw new ApiException('response.vehicle.has_active_rental', [], 422);
        }

        $vehicle->delete();

        return $this->success(
            null,
            'Vehicle deleted successfully.'
        );
    }

    public function restore(
        int $vehicle
    ): JsonResponse {
        $vehicle = $this->owned()
            ->withTrashed()
            ->findOrFail($vehicle);

        if ($vehicle->trashed()) {
            $vehicle->restore();
        }

        $vehicle->load([
            'transportType',
            'activeRental',
        ]);

        return $this->success(
            new VehicleResource($vehicle),
            'Vehicle restored successfully.'
        );
    }

    public function forceDestroy(
        int $vehicle
    ): JsonResponse {
        $vehicle = $this->owned()
            ->withTrashed()
            ->findOrFail($vehicle);

        $vehicle->forceDelete();

        return $this->success(
            null,
            'Vehicle permanently deleted.'
        );
    }

    /** Latest oil / tires / inspection / repair per vehicle, for the fleet cards. */
    private function withService($vehicles): void
    {
        $summaries = app(VehicleServiceSummary::class)->forVehicles($vehicles);
        foreach ($vehicles as $vehicle) {
            $vehicle->setAttribute('service_summary', $summaries[$vehicle->id] ?? null);
        }
    }

    private function owned(): Builder
    {
        return Vehicle::query()->where('carrier_id', auth()->id());
    }

    private function ownedOrFail(int $id): \Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model
    {
        return $this->owned()->findOrFail($id);
    }
}
