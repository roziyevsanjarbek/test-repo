<?php

namespace Database\Factories;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Models\City;
use App\Models\Currency;
use App\Models\TransportOffer;
use App\Models\TransportType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;

class TransportOfferFactory extends Factory
{
    protected $model = TransportOffer::class;

    protected static ?Collection $transportTypeIds = null;

    protected static ?Collection $currencyIds = null;

    public function definition(): array
    {
        $fromCity = City::query()->inRandomOrder()->first();
        $toCity = City::query()->where('id', '!=', $fromCity->id)->inRandomOrder()->first();

        return [
            // Overridden by ->for($driver, 'postable') in the seeder; a
            // random Driver is only a fallback so a bare factory call
            // (e.g. in a test) still produces a valid row — TransportOffer
            // is Driver-only (see App\Models\TransportOffer::postable()).
            'postable_type' => 'driver',
            'postable_id' => DriverProfile::query()->inRandomOrder()->value('id'),

            'from_country_id' => $fromCity->country_id,
            'from_state_id' => $fromCity->state_id,
            'from_city_id' => $fromCity->id,

            'to_country_id' => $toCity->country_id,
            'to_state_id' => $toCity->state_id,
            'to_city_id' => $toCity->id,

            'capacity_weight' => $this->faker->randomFloat(2, 1, 22),
            'capacity_volume' => $this->faker->randomFloat(2, 5, 90),
            'transport_type_id' => $this->transportTypeId(),

            'available_date' => $this->faker->dateTimeBetween('+1 day', '+15 days'),
            'has_partial_cargo' => $this->faker->boolean(30),
            'additional_info' => $this->faker->optional()->sentence(),

            'price' => $this->faker->randomFloat(2, 500, 15000),
            'currency_id' => $this->currencyId(),
            'advance_amount' => $this->faker->optional(0.4)->randomFloat(2, 100, 3000),
            'payment_type' => $this->faker->randomElement(['cash', 'card', 'transfer']),

            'status' => 'active',
        ];
    }

    protected function transportTypeId(): int
    {
        if (static::$transportTypeIds === null) {
            static::$transportTypeIds = TransportType::query()->pluck('id');
        }

        return static::$transportTypeIds->random();
    }

    protected function currencyId(): int
    {
        if (static::$currencyIds === null) {
            static::$currencyIds = Currency::query()->pluck('id');
        }

        return static::$currencyIds->random();
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => 'active']);
    }

    public function matched(): static
    {
        return $this->state(fn () => ['status' => 'matched']);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => 'cancelled']);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['status' => 'expired']);
    }
}
