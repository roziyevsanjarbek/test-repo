<?php

namespace Database\Factories;

use App\Domain\Cargo\Enums\CargoAssignmentStatus;
use App\Domain\Cargo\Models\CargoAssignment;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\Driver\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class CargoAssignmentFactory extends Factory
{
    protected $model = CargoAssignment::class;

    public function definition(): array
    {
        return [
            'cargo_trip_job_id' => CargoTripJob::factory()->closed(),
            'carrier_id' => fn (array $attributes) => CargoTripJob::query()->whereKey($attributes['cargo_trip_job_id'])->value('carrier_id'),
            'driver_id' => DriverProfile::query()->inRandomOrder()->value('id'),
            'vehicle_id' => Vehicle::query()->inRandomOrder()->value('id'),
            'status' => CargoAssignmentStatus::ASSIGNED->value,
            'assigned_at' => now(),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => CargoAssignmentStatus::ACCEPTED->value, 'accepted_at' => now()]);
    }

    public function started(): static
    {
        return $this->state(fn () => [
            'status' => CargoAssignmentStatus::STARTED->value,
            'accepted_at' => now()->subDay(),
            'started_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => CargoAssignmentStatus::COMPLETED->value,
            'accepted_at' => now()->subDays(3),
            'started_at' => now()->subDays(2),
            'completed_at' => now(),
        ]);
    }
}
