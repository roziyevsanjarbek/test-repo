<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Driver\Enums\VehicleRentalStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Exceptions\ApiException;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\VehicleRental;
use App\Http\Controllers\Controller;
use App\Http\Resources\Carrier\VehicleRentalResource;
use App\Http\Requests\Carrier\VehicleRental\IndexVehicleRentalRequest;
use App\Http\Requests\Carrier\VehicleRental\StoreVehicleRentalRequest;
use App\Http\Requests\Carrier\VehicleRental\UpdateVehicleRentalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleRentalController extends Controller
{
    /**
     * Получить список аренд.
     */
    public function index(IndexVehicleRentalRequest $request): JsonResponse
    {
        $carrier = $request->user('carrier');
        $filters = $request->validated();

        $paginator = VehicleRental::query()
            ->whereHas('vehicle', fn ($query) => $query->where('carrier_id', $carrier->id))
            ->with([
                'vehicle',
                'driver.avatar',
            ])
            ->when(
                isset($filters['vehicle_id']),
                fn ($query) => $query->where(
                    'vehicle_id',
                    $filters['vehicle_id']
                )
            )
            ->when(
                isset($filters['driver_id']),
                fn ($query) => $query->where(
                    'driver_id',
                    $filters['driver_id']
                )
            )
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where(
                    'status',
                    $filters['status']
                )
            )
            ->latest()
            ->paginate($request->perPage());

        return $this->responsePagination(
            $paginator,
            VehicleRentalResource::collection($paginator->items()),
            'vehicle_rental.list_retrieved'
        );
    }

    /**
     * Получить одну аренду.
     */
    public function show(Request $request, VehicleRental $vehicleRental): JsonResponse
    {
        $vehicleRental = $this->ownedOrFail($request, $vehicleRental);

        $vehicleRental->load([
            'vehicle',
            'driver',
        ]);

        return $this->success(
            new VehicleRentalResource($vehicleRental),
            'vehicle_rental.retrieved'
        );
    }

    /**
     * Создать аренду.
     */
    public function store(StoreVehicleRentalRequest $request): JsonResponse
    {
        $carrier = $request->user('carrier');
        $validated = $request->validated();

        $vehicleRental = DB::transaction(function () use ($validated, $carrier) {
            // The request already validated vehicle_id/driver_id belong to
            // this carrier — re-scoped here too as defense in depth.
            $vehicle = Vehicle::query()
                ->where('carrier_id', $carrier->id)
                ->lockForUpdate()
                ->findOrFail($validated['vehicle_id']);

            // A vehicle in the workshop can't be handed to a driver.
            if ($vehicle->status === VehicleStatus::REPAIR) {
                throw new ApiException('response.vehicle.in_repair', [], 422);
            }

            // Only an active rental blocks the vehicle; completed and cancelled ones are history.
            $hasActiveRental = VehicleRental::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('status', VehicleRentalStatus::ACTIVE)
                ->exists();

            if ($hasActiveRental) {
                abort(
                    $this->error(
                        'vehicle_rental.active_exists',
                        422
                    )
                );
            }

            // One driver drives one of this carrier's vehicles at a time.
            $driverBusy = VehicleRental::query()
                ->where('driver_id', $validated['driver_id'])
                ->where('status', VehicleRentalStatus::ACTIVE)
                ->whereHas('vehicle', fn ($query) => $query->where('carrier_id', $carrier->id))
                ->exists();

            if ($driverBusy) {
                abort(
                    $this->error(
                        'vehicle_rental.driver_has_active',
                        422
                    )
                );
            }

            $vehicleRental = VehicleRental::create([
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'],
                'status' => VehicleRentalStatus::ACTIVE,
                'started_at' => $validated['started_at'] ?? now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            return $vehicleRental->load([
                'vehicle',
                'driver',
            ]);
        });

        return $this->success(
            new VehicleRentalResource($vehicleRental),
            'vehicle_rental.created',
            201
        );
    }

    /**
     * Завершить или отменить аренду.
     */
    public function update(
        UpdateVehicleRentalRequest $request,
        VehicleRental $vehicleRental
    ): JsonResponse {
        $vehicleRental = $this->ownedOrFail($request, $vehicleRental);

        if ($vehicleRental->status !== VehicleRentalStatus::ACTIVE) {
            return $this->error(
                'vehicle_rental.not_active',
                422
            );
        }

        $validated = $request->validated();

        $vehicleRental->update([
            'status' => $validated['status'],
            'ended_at' => $validated['status'] === VehicleRentalStatus::COMPLETED->value
                ? ($validated['ended_at'] ?? now())
                : null,
            'notes' => $validated['notes'] ?? $vehicleRental->notes,
        ]);

        $vehicleRental->load([
            'vehicle',
            'driver',
        ]);

        return $this->success(
            new VehicleRentalResource($vehicleRental),
            'vehicle_rental.updated'
        );
    }

    /**
     * Scopes a route-bound VehicleRental to the authenticated carrier via
     * its vehicle's owner — a rental belonging to another carrier is
     * reported as 404, never leaking its existence.
     */
    private function ownedOrFail(Request $request, VehicleRental $vehicleRental): VehicleRental
    {
        $carrier = $request->user('carrier');
        $vehicleRental->loadMissing('vehicle');

        abort_if(
            !$vehicleRental->vehicle || $vehicleRental->vehicle->carrier_id !== $carrier->id,
            404,
            'Vehicle rental not found'
        );

        return $vehicleRental;
    }
}