<?php

namespace Database\Factories;

use App\Domain\Cargo\Enums\CargoTripJobStatus;
use App\Domain\Cargo\Models\CargoTripJob;
use App\Domain\Cargo\Models\Location;
use App\Domain\Carrier\Models\Carrier;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

class CargoTripJobFactory extends Factory
{
    protected $model = CargoTripJob::class;

    public function definition(): array
    {
        return [
            'carrier_id' => Carrier::query()->where('status', 'approved')->inRandomOrder()->value('id')
                ?? Carrier::factory(),
            'cargo_name' => $this->faker->randomElement(['Paxta', 'Meva', 'Qurilish materiallari', 'Mebel']),
            'from_location_id' => Location::factory(),
            'to_location_id' => Location::factory(),
            'loading_at' => now()->addDays(2),
            'pay_amount' => $this->faker->randomFloat(2, 200, 3000),
            'pay_currency_id' => Currency::query()->where('code', 'USD')->value('id')
                ?? Currency::query()->inRandomOrder()->value('id'),
            'status' => CargoTripJobStatus::DRAFT->value,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => CargoTripJobStatus::PUBLISHED->value,
            'published_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => CargoTripJobStatus::CLOSED->value,
            'published_at' => now()->subHour(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => CargoTripJobStatus::CANCELLED->value,
            'published_at' => now()->subHour(),
            'cancelled_at' => now(),
            'cancel_reason' => $this->faker->sentence(),
        ]);
    }
}
