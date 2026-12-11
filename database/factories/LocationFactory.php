<?php

namespace Database\Factories;

use App\Domain\Cargo\Models\Location;
use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    protected $model = Location::class;

    protected static ?\Illuminate\Support\Collection $hubCities = null;

    /**
     * A small curated set of real logistics-corridor cities (Central Asia,
     * Russia, Turkey, Europe) so seeded routes look realistic instead of
     * random noise picked out of ~153k cities.
     */
    protected static function hubCities(): \Illuminate\Support\Collection
    {
        if (static::$hubCities !== null) {
            return static::$hubCities;
        }

        $names = ['Tashkent', 'Samarkand', 'Bukhara', 'Almaty', 'Bishkek', 'Astana', 'Moscow', 'Istanbul', 'Ankara', 'Dushanbe'];

        $cities = City::query()
            ->whereIn('name', $names)
            ->get(['id', 'name', 'state_id', 'country_id', 'latitude', 'longitude'])
            ->unique('name')
            ->values();

        if ($cities->isEmpty()) {
            // Fallback for environments without the full world-cities dataset
            // (e.g. a minimal test fixture) — use whatever cities exist.
            $cities = City::query()
                ->limit(20)
                ->get(['id', 'name', 'state_id', 'country_id', 'latitude', 'longitude']);
        }

        return static::$hubCities = $cities;
    }

    public function definition(): array
    {
        $city = static::hubCities()->random();

        return [
            'country_id' => $city->country_id,
            'state_id' => $city->state_id,
            'city_id' => $city->id,
            'address' => $this->faker->streetAddress(),
            'latitude' => (float) $city->latitude + $this->faker->randomFloat(4, -0.05, 0.05),
            'longitude' => (float) $city->longitude + $this->faker->randomFloat(4, -0.05, 0.05),
        ];
    }
}
