<?php

namespace Tests\Feature\Api;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Job\Models\TransportType;
use App\Models\Checkpoint;
use App\Models\QueueRecord;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET carrier/checkpoints and carrier/checkpoints/{id}. Same mysql setup as CarrierFleetTest.
 */
class CarrierCheckpointTest extends TestCase
{
    use DatabaseTransactions;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Only this test's rows, so totals are exact.
        QueueRecord::query()->delete();
        Checkpoint::query()->delete();
    }

    private function carrier(): Carrier
    {
        return Carrier::query()->create([
            'company_name' => 'Checkpoint Carrier '.uniqid(),
            'tin' => (string) random_int(100000000, 999999999),
            'email' => 'cp-'.uniqid().'@example.com',
            'username' => 'cp-'.uniqid(),
            'password' => bcrypt('password'),
            'status' => Carrier::STATUS_APPROVED,
            'agreed_terms' => true,
        ]);
    }

    private function checkpoint(string $name, string $country = 'UZ'): Checkpoint
    {
        return Checkpoint::query()->create(['name' => $name, 'latitude' => 41.5, 'longitude' => 69.4, 'country_code' => $country]);
    }

    private function queue(Checkpoint $checkpoint, string $date, string $status, int $count, string $slot = '10:00:00', ?string $plate = null): void
    {
        foreach (range(1, $count) as $i) {
            QueueRecord::query()->create([
                'checkpoint_id' => $checkpoint->id,
                'plate_number' => $plate ?? strtoupper(uniqid('P')),
                'record_date' => $date,
                'time_slot_start' => $slot,
                'status' => $status,
                'scraped_at' => $date.' 09:30:00',
            ]);
        }
    }

    public function test_overview_lists_every_checkpoint_busiest_first_on_the_latest_day_with_data(): void
    {
        $busy = $this->checkpoint('Yallama');
        $calm = $this->checkpoint('Khorgos', 'CN');
        $empty = $this->checkpoint('Tokmok', 'KG');
        $latest = today()->subDays(2)->toDateString();

        $this->queue($busy, $latest, 'in_queue', 5);
        $this->queue($busy, $latest, 'passed', 2);
        $this->queue($busy, today()->subDays(3)->toDateString(), 'in_queue', 3);
        $this->queue($calm, $latest, 'in_queue', 1);
        $this->queue($calm, $latest, 'canceled', 1);

        $response = $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/checkpoints')
            ->assertOk()
            ->assertJsonPath('data.date', $latest)
            ->assertJsonPath('data.dates', [$latest, today()->subDays(3)->toDateString()])
            ->assertJsonPath('data.summary.checkpoints', 3)
            ->assertJsonPath('data.summary.with_queue', 2)
            ->assertJsonPath('data.summary.in_queue', 6)
            ->assertJsonPath('data.summary.passed', 2)
            ->assertJsonPath('data.summary.canceled', 1)
            ->assertJsonPath('data.summary.busiest.id', $busy->id)
            ->assertJsonPath('data.checkpoints.0.id', $busy->id)
            ->assertJsonPath('data.checkpoints.0.country.code', 'UZ')
            ->assertJsonPath('data.checkpoints.0.week', [0, 0, 0, 0, 0, 3, 5])
            ->assertJsonPath('data.checkpoints.1.id', $calm->id)
            ->assertJsonPath('data.checkpoints.2.id', $empty->id)
            ->assertJsonPath('data.checkpoints.2.in_queue', 0)
            ->assertJsonPath('data.checkpoints.2.updated_at', null);

        // An older day on request.
        $this->getJson('/api/carrier/checkpoints?date='.today()->subDays(3)->toDateString())
            ->assertOk()
            ->assertJsonPath('data.summary.in_queue', 3)
            ->assertJsonPath('data.summary.busiest.id', $busy->id);

        $this->assertNotNull($response->json('data.updated_at'));
    }

    public function test_the_carriers_own_trucks_are_found_in_the_queue_whatever_the_plate_spelling(): void
    {
        $carrier = $this->carrier();
        $checkpoint = $this->checkpoint('Yallama');
        $vehicle = Vehicle::query()->create([
            'carrier_id' => $carrier->id,
            'transport_type_id' => TransportType::query()->value('id'),
            'plate_number' => '01 a 777 bc',
            'status' => 'active',
            'is_available' => true,
        ]);
        $this->queue($checkpoint, today()->toDateString(), 'in_queue', 1, '14:00:00', '01A777BC');
        $this->queue($checkpoint, today()->toDateString(), 'in_queue', 1, '15:00:00', '01B000ZZ');

        $this->actingAs($carrier, 'carrier')
            ->getJson('/api/carrier/checkpoints')
            ->assertOk()
            ->assertJsonCount(1, 'data.my_vehicles')
            ->assertJsonPath('data.my_vehicles.0.vehicle_id', $vehicle->id)
            ->assertJsonPath('data.my_vehicles.0.checkpoint.id', $checkpoint->id)
            ->assertJsonPath('data.my_vehicles.0.status', 'in_queue')
            ->assertJsonPath('data.my_vehicles.0.time_slot_start', '14:00');
    }

    public function test_detail_breaks_one_day_into_hours_and_shows_two_weeks(): void
    {
        $checkpoint = $this->checkpoint('Yallama');
        $other = $this->checkpoint('Khorgos', 'CN');
        $day = today()->toDateString();
        $this->queue($checkpoint, $day, 'in_queue', 3, '08:00:00');
        $this->queue($checkpoint, $day, 'passed', 2, '08:00:00');
        $this->queue($checkpoint, $day, 'in_queue', 1, '23:00:00');
        $this->queue($checkpoint, today()->subDays(13)->toDateString(), 'passed', 4);
        $this->queue($other, $day, 'in_queue', 9, '08:00:00');

        $response = $this->actingAs($this->carrier(), 'carrier')
            ->getJson("/api/carrier/checkpoints/{$checkpoint->id}?date={$day}")
            ->assertOk()
            ->assertJsonPath('data.checkpoint.in_queue', 4)
            ->assertJsonPath('data.checkpoint.passed', 2)
            ->assertJsonCount(24, 'data.hours')
            ->assertJsonPath('data.hours.8', ['hour' => 8, 'in_queue' => 3, 'passed' => 2, 'canceled' => 0])
            ->assertJsonPath('data.hours.23.in_queue', 1)
            ->assertJsonCount(14, 'data.days')
            ->assertJsonPath('data.days.0.passed', 4)
            ->assertJsonPath('data.days.13.in_queue', 4);

        $this->assertSame($day, $response->json('data.days.13.date'));
    }

    public function test_bad_dates_are_rejected_and_guests_are_turned_away(): void
    {
        $this->getJson('/api/carrier/checkpoints')->assertUnauthorized();

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson('/api/carrier/checkpoints?date=11.09.2026')
            ->assertUnprocessable();
    }
}
