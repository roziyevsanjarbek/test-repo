<?php

namespace Database\Factories;

use App\Domain\Cargo\Enums\CargoTripApplicationStatus;
use App\Domain\Cargo\Models\CargoTripApplication;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Carrier\Drivers\DriverProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

class CargoTripApplicationFactory extends Factory
{
    protected $model = CargoTripApplication::class;

    public function definition(): array
    {
        return [
            'cargo_trip_job_id' => CargoTripJob::factory()->published(),
            'driver_id' => DriverProfile::query()->inRandomOrder()->value('id'),
            'status' => CargoTripApplicationStatus::PENDING->value,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => CargoTripApplicationStatus::ACCEPTED->value, 'responded_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['status' => CargoTripApplicationStatus::REJECTED->value, 'responded_at' => now()]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn () => ['status' => CargoTripApplicationStatus::WITHDRAWN->value, 'responded_at' => now()]);
    }
}
