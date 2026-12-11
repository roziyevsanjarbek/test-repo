<?php

namespace App\Domain\Parking\Support;

use App\Domain\Parking\Enums\ParkingAssessment;
use App\Domain\Parking\Enums\ParkingService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

/**
 * Reads truck parking areas from IRU TRANSPark (transpark-app.iru.org).
 *
 * The site has no public API; this talks to the endpoints its own map page
 * uses. Every request needs the PHPSESSID cookie and the `o1` token the home
 * page hands out to that session, so a session is opened before the first
 * call. The map endpoint returns at most 2000 points, so a full box is split
 * into quarters until every piece is under the cap.
 */
class TransParkClient
{
    private const BASE_URL = 'https://transpark-app.iru.org';

    private const WORLD = [-85.0, -179.9, 85.0, 179.9];

    private const MAX_POINTS = 2000;

    private const MAX_DEPTH = 8;

    private ?string $cookie = null;

    private ?string $o1 = null;

    /**
     * Every parking of one country, keyed by TRANSPark id, with what the
     * map popup tells: name, address, road, levels, assessment, services.
     *
     * @return array<string, array<string, mixed>>
     */
    public function parkings(string $countryCode): array
    {
        $countryCode = strtoupper($countryCode);
        $parkings = [];

        foreach ($this->points($countryCode, ...self::WORLD) as $point) {
            if (isset($point['id'], $point['lat'], $point['lng'])) {
                $parkings[(string) $point['id']] = $this->fromMapPoint($point, $countryCode);
            }
        }

        return $parkings;
    }

    /**
     * The DETAILS page of one parking: owner contacts, tariffs, slots and
     * the clean name (the map popup glues the company onto it).
     *
     * @return array<string, mixed>
     */
    public function details(string $id): array
    {
        $html = $this->detailsHtml($id);

        // A long run can outlive the session; the page then comes back empty.
        if (! str_contains($html, 'parking_name')) {
            $this->openSession();
            $html = $this->detailsHtml($id);
        }

        $fields = [];
        preg_match_all(
            '~class="column-details rc-label[^"]*">(.*?)</div>\s*<div class="column-details rc-data[^"]*">(.*?)</div>~s',
            $html,
            $matches,
            PREG_SET_ORDER,
        );
        foreach ($matches as [, $label, $value]) {
            $fields[rtrim($this->text($label), ':')] = $this->text($value);
        }

        if (! str_contains($html, 'parking_name')) {
            throw new RuntimeException("TRANSPark details for {$id} came back empty.");
        }

        $value = fn (string $label) => $this->blankToNull($fields[$label] ?? null);

        preg_match('~class="parking_name">(.*?)</span>~s', $html, $name);
        preg_match('~class="parking-type">(.*?)</div>~s', $html, $assessment);
        preg_match('~\(([A-Z]{3})\)~', $fields['Currency'] ?? '', $currency);
        $slots = $value('Number of parking slots');

        return array_filter([
            'name' => $this->blankToNull($this->text($name[1] ?? '')),
            'company' => $value('Company'),
            'address' => $value('Address'),
            'nearest_town' => $value('Nearest town'),
            'zip' => $value('ZIP/Postal'),
            'road' => $value('Road name/number'),
            'assessment' => $this->assessment($this->text($assessment[1] ?? ''))?->value,
            'slots' => $slots !== null && ctype_digit($slots) ? (int) $slots : null,
            'tariff_hour' => $value('Tariff per hour'),
            'tariff_day' => $value('Tariff per day'),
            'currency' => $currency[1] ?? null,
            'phone' => $value('Tel'),
            'email' => $value('Email'),
            'website' => $value('Website'),
        ], fn ($v) => $v !== null);
    }

    private function detailsHtml(string $id): string
    {
        return $this->get('/transpark-display-action', 'service=1&id='.rawurlencode($id))->body();
    }

    /**
     * Map points inside a box; a box that hits the cap is split in four.
     *
     * @return array<int, array<string, mixed>>
     */
    private function points(string $countryCode, float $south, float $west, float $north, float $east, int $depth = 0): array
    {
        $bounds = sprintf('((%s, %s), (%s, %s))', $south, $west, $north, $east);
        $query = 'o=advanced&id2_country='.$countryCode.'&stars=&locks=&layers%5B%5D=tpa'
            .'&o1='.$this->o1().'&bounds='.rawurlencode($bounds);

        $points = $this->get('/transpark-ws-action', $query)->json();

        if (! is_array($points)) {
            throw new RuntimeException("TRANSPark map for {$countryCode} did not return a list.");
        }

        if (count($points) < self::MAX_POINTS || $depth >= self::MAX_DEPTH) {
            return $points;
        }

        // TRANSPark answers [] to a box with an edge at exactly 0, so the cut never lands there.
        $midLat = round(($south + $north) / 2, 4) ?: 0.0001;
        $midLng = round(($west + $east) / 2, 4) ?: 0.0001;

        $quarters = array_merge(
            $this->points($countryCode, $south, $west, $midLat, $midLng, $depth + 1),
            $this->points($countryCode, $south, $midLng, $midLat, $east, $depth + 1),
            $this->points($countryCode, $midLat, $west, $north, $midLng, $depth + 1),
            $this->points($countryCode, $midLat, $midLng, $north, $east, $depth + 1),
        );

        // The quarters cover the whole box, so they can't hold fewer parkings than its capped answer.
        if (count(array_unique(array_column($quarters, 'id'))) < count($points)) {
            throw new RuntimeException("TRANSPark map for {$countryCode} lost parkings when split ({$bounds}).");
        }

        return $quarters;
    }

    /**
     * The popup HTML is: <strong>name[ - company]</strong>, country,
     * [address], [Route: ...], lock/star images, assessment line, service icons.
     *
     * @param  array<string, mixed>  $point
     * @return array<string, mixed>
     */
    private function fromMapPoint(array $point, string $countryCode): array
    {
        $html = (string) ($point['html'] ?? '');

        preg_match('~<strong>(.*?)</strong>(.*)~s', $html, $parts);
        $lines = array_values(array_filter(array_map(
            fn (string $line) => $this->text($line),
            preg_split('~<br\s*/?>~i', $parts[2] ?? ''),
        )));

        // $lines[0] is the country name; the address, when there is one, comes next.
        $address = null;
        $road = null;
        foreach (array_slice($lines, 1) as $line) {
            if (str_starts_with($line, 'Route:')) {
                $road = $this->blankToNull(trim(substr($line, 6)));
            } elseif ($address === null && $road === null && ! $this->isAssessmentLine($line)) {
                $address = $line;
            }
        }

        preg_match('~(\d)locks\.png~', $html, $locks);
        preg_match('~(\d)stars\.png~', $html, $stars);
        preg_match_all('~station-services/ico_(\w+)\.png~', $html, $icons);

        $services = array_values(array_unique(array_filter(array_map(
            fn (string $icon) => ParkingService::fromTransParkIcon($icon)?->value,
            $icons[1],
        ))));

        return [
            'source_id' => (string) $point['id'],
            'name' => $this->text($parts[1] ?? '') ?: 'TRANSPark #'.$point['id'],
            'country_code' => $countryCode,
            'latitude' => round((float) $point['lat'], 7),
            'longitude' => round((float) $point['lng'], 7),
            'address' => $address,
            'road' => $road,
            'security_level' => isset($locks[1]) ? (int) $locks[1] : null,
            'comfort_level' => isset($stars[1]) ? (int) $stars[1] : null,
            'assessment' => $this->assessment(implode(' ', $lines))?->value,
            'services' => $services,
        ];
    }

    private function isAssessmentLine(string $line): bool
    {
        return stripos($line, 'assessment') !== false || stripos($line, 'certif') !== false;
    }

    /** "Not certified" and "No self-assessment" both mean nobody rated it. */
    private function assessment(string $text): ?ParkingAssessment
    {
        $text = strtolower($text);

        return match (true) {
            str_contains($text, 'not certif'), str_contains($text, 'no self') => null,
            str_contains($text, 'certif') => ParkingAssessment::CERTIFIED,
            str_contains($text, 'self') => ParkingAssessment::SELF_ASSESSED,
            default => null,
        };
    }

    private function o1(): string
    {
        if ($this->o1 === null) {
            $this->openSession();
        }

        return $this->o1;
    }

    /** Loads the home page for a PHPSESSID cookie and that session's `o1`. */
    private function openSession(): void
    {
        $response = $this->request()->get(self::BASE_URL.'/')->throw();

        preg_match('~PHPSESSID=([^;]+)~', implode(';', $response->headers()['Set-Cookie'] ?? []), $session);
        preg_match('~o1=(\d+)~', $response->body(), $o1);

        if (! isset($o1[1])) {
            throw new RuntimeException('TRANSPark home page has no o1 token — the site may have changed.');
        }

        $this->cookie = isset($session[1]) ? 'PHPSESSID='.$session[1] : null;
        $this->o1 = $o1[1];
    }

    private function get(string $path, string $query): Response
    {
        if ($this->o1 === null) {
            $this->openSession();
        }

        Sleep::usleep((int) config('services.transpark.delay_ms', 700) * 1000);

        $request = $this->request()->withHeaders(array_filter([
            'Cookie' => $this->cookie,
            'Referer' => self::BASE_URL.'/',
            'X-Requested-With' => 'XMLHttpRequest',
        ]));

        return $request->retry(3, 2000, throw: false)->get(self::BASE_URL.$path.'?'.$query)->throw();
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; izisol-parking-sync/1.0)',
            'Accept' => '*/*',
        ])
            ->connectTimeout(10)
            ->timeout(60);
    }

    private function text(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('~\s+~u', ' ', str_replace("\u{a0}", ' ', $text)));
    }

    private function blankToNull(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' || $value === 'No information available' ? null : $value;
    }
}
