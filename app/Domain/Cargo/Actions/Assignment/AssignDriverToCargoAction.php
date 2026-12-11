<?php

namespace App\Domain\Cargo\Actions\Assignment;

use App\Domain\Cargo\Exceptions\CargoStateException;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Cargo\Support\CargoNotifier;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Enums\VehicleStatus;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Repositories\Contracts\Cargo\CargoAssignmentRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * A Carrier putting one of its own Employees on a trip (CargoAssignment) —
 * e.g. the driver it accepted for the trip job became unavailable.
 *
 * The currently active assignment row is always closed (status=cancelled,
 * cancel_reason set) and a brand new row is inserted carrying the new
 * driver/vehicle — history is never overwritten.
 *
 * The whole check-then-act sequence runs inside a transaction with the
 * target Driver's row locked first — the same "1 Driver = 1 active trip"
 * invariant enforced everywhere else a Driver gets committed, so two flows
 * cannot commit the same Driver at the same time.
 */
class AssignDriverToCargoAction
{
    public function __construct(
        private readonly CargoAssignmentRepositoryInterface $assignments,
        private readonly CargoNotifier $notifier,
    ) {
    }

    public function execute(CargoAssignment $current, Carrier $carrier, int $driverId, ?int $vehicleId = null): CargoAssignment
    {
        if ((string) $current->carrier_id !== (string) $carrier->getKey()) {
            throw new CargoStateException('This assignment does not belong to your carrier account.');
        }

        if (! $current->isActive()) {
            throw new CargoStateException('This assignment is no longer active.');
        }

        if ($vehicleId !== null) {
            $ownsVehicle = Vehicle::query()
                ->where('id', $vehicleId)
                ->where('carrier_id', $carrier->getKey())
                ->exists();

            if (! $ownsVehicle) {
                throw new CargoStateException('That vehicle does not belong to your carrier account.');
            }

            if (Vehicle::query()->whereKey($vehicleId)->where('status', VehicleStatus::REPAIR)->exists()) {
                throw new CargoStateException('That vehicle is in repair.');
            }
        }

        $previousDriverId = $current->driver_id;

        $assignment = DB::transaction(function () use ($current, $carrier, $driverId, $vehicleId) {
            DriverProfile::lock($driverId);

            $isEmployed = Employee::query()
                ->where('carrier_id', $carrier->getKey())
                ->where('driver_id', $driverId)
                ->where('status', EmployeeStatus::ACTIVE->value)
                ->exists();

            if (! $isEmployed) {
                throw new CargoStateException('That driver is not an active employee of your carrier account.');
            }

            if ($this->assignments->hasActiveAssignment($driverId, excludingAssignmentId: $current->id)) {
                throw new CargoStateException('That driver already has another active cargo/trip.');
            }

            return $this->assignments->replaceDriver(
                $current,
                $driverId,
                $vehicleId,
                $current->driver_id ? 'Reassigned to a different driver.' : 'Superseded by driver assignment.',
            );
        });

        $this->notifier->driverReplaced($assignment, $previousDriverId);

        return $assignment;
    }
}
