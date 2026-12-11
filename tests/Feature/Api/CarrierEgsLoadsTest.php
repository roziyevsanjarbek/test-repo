<?php

namespace Tests\Feature\Api;

use App\Domain\Carrier\Models\Carrier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * EGS (Zanjeer CRM) loads in the carrier panel. The CRM is faked; same mysql
 * setup as CarrierFleetTest.
 */
class CarrierEgsLoadsTest extends TestCase
{
    use DatabaseTransactions;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
        $this->app['config']->set('services.zanjeer.url', 'https://crm.test/api/v1');
        $this->app['config']->set('services.zanjeer.token', 'test-token');
    }

    private function carrier(): Carrier
    {
        return Carrier::query()->create([
            'company_name' => 'EGS Loads Carrier '.uniqid(),
            'tin' => (string) random_int(100000000, 999999999),
            'email' => 'egs-'.uniqid().'@example.com',
            'username' => 'egs-'.uniqid(),
            'password' => bcrypt('password'),
            'status' => Carrier::STATUS_APPROVED,
            'agreed_terms' => true,
        ]);
    }

    public function test_a_carrier_gets_a_page_of_egs_loads_shaped_for_display(): void
    {
        Http::fake([
            'crm.test/*' => Http::response(['data' => [
                'current_page' => 2,
                'per_page' => 15,
                'total' => 31,
                'data' => [[
                    'id' => 15615,
                    'cargo_name' => 'ПРЕДОПЛАТА SVC',
                    'loading_at' => '2026-03-09',
                    'shipment_type' => ['location' => '28.26, 109.69', 'transport_type_id' => 2, 'count_of_cars' => 3],
                    'addresses' => [
                        ['is_from' => 0, 'address' => 'Uzbekistan, Tashkent'],
                        ['is_from' => 1, 'address' => 'China, Jishou'],
                    ],
                    'operations' => [['user' => ['name' => 'Operator One', 'auth' => ['phone_number' => '+998901112233']]]],
                ]],
            ]]),
        ]);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/egs-loads?page=2')
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.last_page', 3)
            ->assertJsonPath('pagination.total', 31)
            ->assertJsonPath('data.0.id', 15615)
            ->assertJsonPath('data.0.title', 'ПРЕДОПЛАТА SVC')
            ->assertJsonPath('data.0.from_address', 'China, Jishou')
            ->assertJsonPath('data.0.to_address', 'Uzbekistan, Tashkent')
            ->assertJsonPath('data.0.from_lat', 28.26)
            ->assertJsonPath('data.0.count_of_cars', 3)
            ->assertJsonPath('data.0.operator.phone', '+998901112233')
            ->assertJsonPath('data.0.addresses.0', ['address' => 'China, Jishou', 'is_from' => true])
            ->assertJsonPath('data.0.addresses.1', ['address' => 'Uzbekistan, Tashkent', 'is_from' => false]);

        Http::assertSent(fn ($request) => $request['page'] == 2 && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_the_search_goes_to_the_crm_as_a_cargo_name_filter(): void
    {
        Http::fake(['crm.test/*' => Http::response(['data' => ['current_page' => 1, 'per_page' => 15, 'total' => 0, 'data' => []]])]);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/egs-loads?search='.urlencode(' кофе '))
            ->assertOk()
            ->assertJsonPath('pagination.total', 0);

        Http::assertSent(fn ($request) => ($request['filter']['cargo_name'] ?? null) === 'кофе');
    }

    public function test_a_crm_failure_is_a_502_not_an_empty_list(): void
    {
        Http::fake(['crm.test/*' => Http::response('down', 500)]);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/egs-loads')
            ->assertStatus(502);
    }

    public function test_guests_are_turned_away(): void
    {
        Http::fake();

        $this->getJson('/api/carrier/egs-loads')->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_the_map_takes_the_newest_loads_with_a_loading_point_and_is_cached(): void
    {
        $search = 'map-'.uniqid();
        $row = fn (int $id, ?string $location) => [
            'id' => $id,
            'cargo_name' => "Load {$id}",
            'loading_at' => '2026-10-14',
            'shipment_type' => ['location' => $location, 'transport_type_id' => 2],
            'addresses' => [['is_from' => 1, 'address' => 'Gomel'], ['is_from' => 0, 'address' => 'Tashkent']],
            'operations' => [],
        ];
        Http::fake([
            'crm.test/*' => Http::sequence()
                ->push(['data' => ['current_page' => 1, 'per_page' => 100, 'total' => 250, 'data' => [$row(3, '52.43, 30.99'), $row(2, null)]]])
                ->push(['data' => ['current_page' => 2, 'per_page' => 100, 'total' => 250, 'data' => [$row(1, '0, 0')]]])
                ->push(['data' => ['current_page' => 3, 'per_page' => 100, 'total' => 250, 'data' => [$row(4, '41.3, 69.2')]]]),
        ]);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/egs-loads/map?search='.$search)
            ->assertOk()
            ->assertJsonPath('data.scanned', 4)
            ->assertJsonCount(2, 'data.loads')
            ->assertJsonPath('data.loads.0.id', 3)
            ->assertJsonPath('data.loads.0.from_lat', 52.43)
            ->assertJsonPath('data.loads.0.from_address', 'Gomel')
            ->assertJsonPath('data.loads.1.id', 4);

        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request['per_page'] == 100 && $request['filter']['cargo_name'] === $search);

        // Panning again within five minutes doesn't call the CRM.
        $this->getJson('/api/carrier/egs-loads/map?search='.$search)->assertOk()->assertJsonCount(2, 'data.loads');
        Http::assertSentCount(3);
    }
}
