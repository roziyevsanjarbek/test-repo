<?php

namespace Database\Factories;

use App\Domain\Carrier\Drivers\DriverProfile;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Models\City;
use App\Models\Currency;
use App\Models\TransportType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;

class TruckListingFactory extends Factory
{
    protected $model = TruckListing::class;

    protected static ?Collection $transportTypeIds = null;

    protected static ?Collection $currencyIds = null;

    public function definition(): array
    {
        $city = City::query()->inRandomOrder()->first();

        return [
            // Overridden by ->for($seller, 'seller') in the seeder; a
            // random Driver is only a fallback so a bare factory call
            // (e.g. in a test) still produces a valid row.
            'seller_type' => 'driver',
            'seller_id' => DriverProfile::query()->inRandomOrder()->value('id'),

            'transport_type_id' => $this->transportTypeId(),
            'brand' => $this->faker->randomElement(['MAN', 'Volvo', 'Scania', 'Mercedes-Benz', 'DAF', 'Iveco', 'KamAZ', 'Isuzu', 'Hyundai']),
            'model' => $this->faker->bothify('?? ####'),
            'year_manufactured' => $this->faker->numberBetween(2005, 2024),
            'year_commissioned' => $this->faker->optional(0.6)->numberBetween(2006, 2024),
            'vin' => strtoupper($this->faker->bothify('#?#?#?#?#?#?#?#?#')),
            'vin_verified' => $this->faker->boolean(30),
            'plate_number' => strtoupper($this->faker->bothify('##?###??')),
            'plate_hidden' => true,

            'country_id' => $city->country_id,
            'state_id' => $city->state_id,
            'city_id' => $city->id,

            'price' => $this->faker->randomFloat(2, 15000, 250000),
            'currency_id' => $this->currencyId(),
            'price_type' => $this->faker->randomElement(['qatiy', 'kelishiladi']),
            'barter_allowed' => $this->faker->boolean(10),
            'credit_allowed' => $this->faker->boolean(20),
            'installment_allowed' => $this->faker->boolean(15),
            'contact_phone' => '+998'.$this->faker->numerify('#########'),

            'mileage_km' => $this->faker->numberBetween(50000, 900000),
            'mileage_status' => $this->faker->randomElement(['original', 'aniqlanmagan', 'ozgartirilgan', 'hujjat_bilan_tasdiqlangan']),
            'mileage_at_last_service' => $this->faker->optional(0.5)->numberBetween(10000, 900000),
            'service_history_exists' => $this->faker->randomElement(['ha', 'yoq', 'bilmayman']),

            'engine_condition_quick' => $this->faker->randomElement(['juda_yaxshi', 'yaxshi', 'ortacha', 'tamir_kerak']),
            'transmission_condition_quick' => $this->faker->randomElement(['juda_yaxshi', 'yaxshi', 'ortacha', 'tamir_kerak']),
            'tires_condition_quick' => $this->faker->randomElement(['juda_yaxshi', 'yaxshi', 'ortacha', 'tamir_kerak']),
            'had_accident_quick' => $this->faker->randomElement(['ha', 'yoq', 'bilmayman']),

            'status' => 'faol',
            'completeness_percent' => $this->faker->numberBetween(40, 100),
            'trust_score' => $this->faker->numberBetween(0, 100),

            'published_at' => now(),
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
        return $this->state(fn () => ['status' => 'faol', 'published_at' => now()]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => 'qoralama', 'published_at' => null]);
    }

    public function sold(): static
    {
        return $this->state(fn () => ['status' => 'sotilgan']);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => 'arxivlangan']);
    }
}
