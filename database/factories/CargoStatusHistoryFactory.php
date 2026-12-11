<?php

namespace Database\Factories;

use App\Domain\Cargo\Enums\CargoOperationalStatus;
use App\Domain\Cargo\Models\CargoStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

class CargoStatusHistoryFactory extends Factory
{
    protected $model = CargoStatusHistory::class;

    public function definition(): array
    {
        return [
            'status' => $this->faker->randomElement(CargoOperationalStatus::cases())->value,
            'occurred_at' => $this->faker->dateTimeBetween('-5 days', 'now'),
            'latitude' => $this->faker->randomFloat(7, 38, 55),
            'longitude' => $this->faker->randomFloat(7, 55, 70),
            'comment' => $this->faker->optional()->sentence(),
        ];
    }
}
