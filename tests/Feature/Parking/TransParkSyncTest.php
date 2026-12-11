<?php

namespace Tests\Feature\Parking;

use App\Domain\Parking\Models\TruckParking;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * transpark:sync against a faked TRANSPark. Parkings go to a made-up
 * country (ZZ) so the real synced rows never mix in.
 */
class TransParkSyncTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, array<string, mixed>> what the faked map endpoint returns for the whole world */
    private array $points = [];

    /** @var array<string, string> faked DETAILS pages by id */
    private array $details = [];

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        config(['services.transpark.delay_ms' => 0]);

        Http::fake(function (Request $request) {
            $url = $request->url();

            if ($url === 'https://transpark-app.iru.org/') {
                return Http::response('<script>var u = "/transpark-ws-action?o=advanced&o1=555";</script>', 200, [
                    'Set-Cookie' => 'PHPSESSID=abc123; path=/',
                ]);
            }

            if (! str_contains($request->header('Cookie')[0] ?? '', 'PHPSESSID=abc123') || ! str_contains($url, 'o1=555') && str_contains($url, 'ws-action')) {
                return Http::response([], 200);
            }

            if (str_contains($url, '/transpark-ws-action')) {
                return Http::response($this->pointsIn($url));
            }

            parse_str(parse_url($url, PHP_URL_QUERY), $query);

            return isset($this->details[$query['id']])
                ? Http::response($this->details[$query['id']])
                : Http::response('', 500);
        });
    }

    public function test_it_saves_map_data_and_details(): void
    {
        $this->points = [$this->point('9001', 41.3, 69.2, '<strong>Alfa Park - Alfa LLC</strong><br /><br />Uzbekistan<br />Amir Temur 1<br />Route: M39, E40<br /><br />'
            .'<img src="/inc/app/transpark/pix/cert/3locks.png" alt="Locks: 3" /><br /><img src="/inc/app/transpark/pix/cert/2stars.png" alt="Stars: 2" /><br />based on a self-assessment<br /><br />'
            .'<img src="/inc/app/transpark/pix/station-services/ico_guard.png" /> <img src="/inc/app/transpark/pix/station-services/ico_flood_lit.png" /> <img src="/inc/app/transpark/pix/station-services/ico_other.png" />')];
        $this->details['9001'] = $this->detailsPage('Alfa Park', [
            'Tariff per hour' => 'one hour is free',
            'Tariff per day' => '36h - 10 €',
            'Currency' => 'Euro&nbsp;(EUR)',
            'Company' => 'Alfa &quot;LLC&quot;',
            'Tel' => '+998 90 000 00 00',
            'Email' => 'info@alfa.test',
            'ZIP/Postal' => '100000',
            'Nearest town' => 'Tashkent',
            'Number of parking slots' => '120',
        ]);

        $this->artisan('transpark:sync', ['country' => ['zz']])->assertSuccessful();

        $parking = TruckParking::query()->where('source_id', '9001')->firstOrFail();
        $this->assertSame('transpark', $parking->source);
        $this->assertSame('Alfa Park', $parking->name);
        $this->assertSame('Alfa "LLC"', $parking->company);
        $this->assertSame('ZZ', $parking->country_code);
        $this->assertSame('Amir Temur 1', $parking->address);
        $this->assertSame('M39, E40', $parking->road);
        $this->assertSame(3, $parking->security_level);
        $this->assertSame(2, $parking->comfort_level);
        $this->assertSame('self_assessed', $parking->assessment->value);
        $this->assertSame(['guard', 'lighting'], $parking->services);
        $this->assertSame(120, $parking->slots);
        $this->assertSame('36h - 10 €', $parking->tariff_day);
        $this->assertSame('EUR', $parking->currency);
        $this->assertSame('Tashkent', $parking->nearest_town);
        $this->assertNotNull($parking->details_synced_at);
    }

    public function test_a_second_run_keeps_the_clean_name_skips_fresh_details_and_removes_gone_parkings(): void
    {
        $this->points = [
            $this->point('9001', 41.3, 69.2, '<strong>Alfa Park - Alfa LLC</strong><br /><br />Uzbekistan<br />'),
            $this->point('9002', 41.4, 69.3, '<strong>Beta</strong><br /><br />Uzbekistan<br />No self-assessment<br />'),
        ];
        $this->details['9001'] = $this->detailsPage('Alfa Park', ['Company' => 'Alfa LLC']);
        $this->details['9002'] = $this->detailsPage('Beta', []);
        $this->artisan('transpark:sync', ['country' => ['ZZ']])->assertSuccessful();

        $this->points = [$this->point('9001', 41.31, 69.21, '<strong>Alfa Park - Alfa LLC</strong><br /><br />Uzbekistan<br />')];
        $this->details = [];
        $this->travel(2)->seconds();
        $this->artisan('transpark:sync', ['country' => ['ZZ']])->assertSuccessful();

        $parking = TruckParking::query()->where('source_id', '9001')->firstOrFail();
        $this->assertSame('Alfa Park', $parking->name);
        $this->assertSame(41.31, $parking->latitude);
        $this->assertDatabaseMissing('truck_parkings', ['source' => 'transpark', 'source_id' => '9002']);
        Http::assertSentCount(1 + 1 + 2 + 1 + 1);
    }

    public function test_a_box_over_the_2000_cap_is_split_into_quarters(): void
    {
        // 2000 points north-east, 5 south-west: the world box hits the cap.
        $this->points = [
            ...array_map(fn ($i) => $this->point((string) (10000 + $i), 10 + $i / 1000, 10 + $i / 1000, '<strong>NE '.$i.'</strong>'), range(1, 2000)),
            ...array_map(fn ($i) => $this->point((string) (20000 + $i), -10 - $i, -10 - $i, '<strong>SW '.$i.'</strong>'), range(1, 5)),
        ];

        $this->artisan('transpark:sync', ['country' => ['ZZ'], '--no-details' => true])->assertSuccessful();

        $this->assertSame(2005, TruckParking::query()->where('country_code', 'ZZ')->count());
    }

    public function test_failed_details_are_counted_and_the_map_data_is_kept(): void
    {
        $this->points = [$this->point('9003', 41.3, 69.2, '<strong>Gamma</strong><br /><br />Uzbekistan<br />')];

        $this->artisan('transpark:sync', ['country' => ['ZZ']])
            ->expectsOutputToContain('1 found, 1 new, 0 updated, 0 details (1 failed), 0 removed')
            ->assertSuccessful();

        $parking = TruckParking::query()->where('source_id', '9003')->firstOrFail();
        $this->assertSame('Gamma', $parking->name);
        $this->assertNull($parking->details_synced_at);
    }

    public function test_details_stop_at_the_limit_across_countries(): void
    {
        $this->points = [
            $this->point('9004', 41.3, 69.2, '<strong>Delta</strong>'),
            $this->point('9005', 41.4, 69.3, '<strong>Epsilon</strong>'),
        ];
        $this->details['9004'] = $this->detailsPage('Delta', []);
        $this->details['9005'] = $this->detailsPage('Epsilon', []);

        $this->artisan('transpark:sync', ['country' => ['ZZ', 'ZZ'], '--details-limit' => 1])->assertSuccessful();

        $this->assertSame(1, TruckParking::query()->where('country_code', 'ZZ')->whereNotNull('details_synced_at')->count());
    }

    public function test_not_certified_and_no_self_assessment_mean_no_assessment(): void
    {
        $this->points = [$this->point('9006', 41.3, 69.2, '<strong>Zeta</strong><br /><br />Lithuania<br />No self-assessment<br />')];
        $this->details['9006'] = str_replace('Self assessed', 'Not certified', $this->detailsPage('Zeta', []));

        $this->artisan('transpark:sync', ['country' => ['ZZ']])->assertSuccessful();

        $this->assertNull(TruckParking::query()->where('source_id', '9006')->firstOrFail()->assessment);
    }

    /** The faked map endpoint: points inside the requested bounds, cut at 2000 like the real one. */
    private function pointsIn(string $url): array
    {
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        preg_match_all('~-?[\d.]+~', $query['bounds'], $numbers);
        [$south, $west, $north, $east] = array_map('floatval', $numbers[0]);

        // Like the real site: an edge at exactly 0 gets an empty answer.
        if (in_array(0.0, [$south, $west, $north, $east], true)) {
            return [];
        }

        $inside = array_filter($this->points, fn ($p) => $p['lat'] >= $south && $p['lat'] <= $north && $p['lng'] >= $west && $p['lng'] <= $east);

        return array_slice(array_values($inside), 0, 2000);
    }

    private function point(string $id, float $lat, float $lng, string $body): array
    {
        return ['id' => $id, 'lat' => $lat, 'lng' => $lng, 'pimage' => 'tpa/2.png', 'html' => '<div class="info_window">'.$body.'</div>'];
    }

    private function detailsPage(string $name, array $fields): string
    {
        $rows = '';
        foreach ($fields as $label => $value) {
            $rows .= '<div class="column-details rc-label ">'.$label.':</div><div class="column-details rc-data ">'.$value.'</div><div class="clear"></div>';
        }

        return '<div class="box-title um_title">Parking area:<span class="parking_name">'.$name.'</span></div>'
            .'<div class="parking-type">Self assessed</div>'.$rows;
    }
}
