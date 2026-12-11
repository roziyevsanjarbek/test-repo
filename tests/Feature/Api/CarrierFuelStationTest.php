<?php

namespace Tests\Feature\Api;

use App\Domain\Carrier\Models\Carrier;
use App\Models\FuelStation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * carrier/fuel-stations*. Same mysql setup as CarrierFleetTest. Stations are
 * put in a made-up country (ZZ) in the middle of the ocean so the real OSM
 * rows never mix in.
 */
class CarrierFuelStationTest extends TestCase
{
    use DatabaseTransactions;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
    }

    private function carrier(): Carrier
    {
        return Carrier::query()->create([
            'company_name' => 'Fuel Carrier '.uniqid(),
            'tin' => (string) random_int(100000000, 999999999),
            'email' => 'fuel-'.uniqid().'@example.com',
            'username' => 'fuel-'.uniqid(),
            'password' => bcrypt('password'),
            'status' => Carrier::STATUS_APPROVED,
            'agreed_terms' => true,
        ]);
    }

    private function station(array $attributes, array $fuels = []): FuelStation
    {
        $station = FuelStation::query()->create([
            'source' => 'test',
            'source_id' => uniqid(),
            'country_code' => 'ZZ',
            'latitude' => -40.0,
            'longitude' => -120.0,
            ...$attributes,
        ]);
        $station->fuelTypes()->createMany(array_map(fn ($type) => ['fuel_type' => $type], $fuels));

        return $station;
    }

    public function test_the_table_filters_by_fuel_group_and_lists_nearest_first(): void
    {
        $near = $this->station(['name' => 'Near', 'latitude' => -40.01, 'longitude' => -120.0], ['hgv_diesel', 'octane_95']);
        $far = $this->station(['name' => 'Far', 'latitude' => -40.3, 'longitude' => -120.0], ['diesel:class2']);
        $this->station(['name' => 'Gas only', 'latitude' => -40.02, 'longitude' => -120.0], ['metan']);
        $this->station(['name' => 'Way off', 'latitude' => -45.0, 'longitude' => -120.0], ['diesel']);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/fuel-stations?country=zz&fuel=diesel&lat=-40&lng=-120&radius_km=100')
            ->assertOk()
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('data.0.id', $near->id)
            ->assertJsonPath('data.0.fuels', ['diesel', 'petrol'])
            ->assertJsonPath('data.0.fuel_types', ['hgv_diesel', 'octane_95'])
            ->assertJsonPath('data.0.distance_km', 1.1)
            ->assertJsonPath('data.1.id', $far->id);

        $this->getJson('/api/carrier/fuel-stations?country=ZZ&fuel=methane')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.name', 'Gas only')
            ->assertJsonPath('data.0.fuels', ['methane']);
    }

    public function test_search_matches_name_brand_and_address_and_placeholder_brands_are_hidden(): void
    {
        $this->station(['name' => null, 'brand' => 'Zanjeer Oil']);
        $this->station(['name' => 'Roadside', 'address' => 'Zanjeer street 5']);
        $this->station(['name' => 'Other', 'brand' => 'АЗС']);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/fuel-stations?country=ZZ&search=zanjeer')
            ->assertOk()
            ->assertJsonPath('pagination.total', 2);

        $this->getJson('/api/carrier/fuel-stations?country=ZZ&search=Other')
            ->assertOk()
            ->assertJsonPath('data.0.brand', null);
    }

    public function test_summary_counts_each_station_once_per_fuel_group(): void
    {
        $this->station([], ['diesel', 'euro_diesel', 'adblue:canister']);
        $this->station([], ['lpg']);
        $this->station(['name' => 'Named']);

        $response = $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/fuel-stations/summary')
            ->assertOk()
            ->assertJsonStructure(['data' => ['total', 'named', 'with_fuels', 'synced_at', 'fuels', 'countries', 'brands']]);

        $zz = collect($response->json('data.countries'))->firstWhere('code', 'ZZ');
        $this->assertSame(3, $zz['total']);
        $this->assertSame(['diesel' => 1, 'petrol' => 0, 'lpg' => 1, 'methane' => 0, 'adblue' => 1, 'electric' => 0], $zz['fuels']);
    }

    public function test_map_clusters_by_viewport_and_detail_lists_neighbours(): void
    {
        $a = $this->station(['name' => 'A'], ['lpg']);
        $this->station(['name' => 'B', 'latitude' => -40.05], ['diesel']);
        $this->station(['name' => 'C', 'latitude' => -40.1], ['lpg']);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/fuel-stations/map?min_lat=-41&max_lat=-39&min_lng=-121&max_lng=-119&zoom=16&fuel=lpg')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'station');

        $this->getJson('/api/carrier/fuel-stations/map?min_lat=-41&max_lat=-39&min_lng=-121&max_lng=-119&zoom=3')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'cluster')
            ->assertJsonPath('data.0.count', 3);

        $this->getJson("/api/carrier/fuel-stations/{$a->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'A')
            ->assertJsonCount(2, 'data.nearby')
            ->assertJsonPath('data.nearby.0.name', 'B');
    }

    public function test_bad_filters_are_rejected_and_guests_are_turned_away(): void
    {
        $this->getJson('/api/carrier/fuel-stations')->assertUnauthorized();

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/fuel-stations?fuel=kerosene&lat=41')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fuel', 'lng']);
    }
}
