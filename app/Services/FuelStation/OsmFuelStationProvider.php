<?php

namespace App\Services\FuelStation;

use App\Contracts\FuelStation\FuelStationProviderInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OsmFuelStationProvider implements FuelStationProviderInterface
{
    /**
     * Public Overpass mirrors, tried in order. The primary server (or any
     * mirror) can rate-limit or outright block an IP that sends too many
     * heavy queries, so falling through to the next mirror keeps syncing
     * working instead of failing the whole country.
     */
    private const ENDPOINTS = [
        'https://overpass-api.de/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
        'https://lz4.overpass-api.de/api/interpreter',
        'https://overpass.openstreetmap.fr/api/interpreter',
        'https://overpass.openstreetmap.ru/api/interpreter',
    ];

    private const MAX_ATTEMPTS_PER_ENDPOINT = 2;
    private const RETRYABLE_STATUSES = [429, 502, 503, 504];

    public function fetch(string $countryCode): array
    {
        $countryCode = strtoupper($countryCode);

        $query = <<<OVERPASS
            [out:json][timeout:180];
            area["ISO3166-1"="{$countryCode}"][admin_level=2]->.searchArea;
            node(area.searchArea)["amenity"="fuel"];
            out body;
            OVERPASS;

        $response = $this->request($query, $countryCode);

        if (!$response) {
            return [];
        }

        $elements = $response->json('elements', []);

        return collect($elements)
            ->filter(fn (array $element) => isset($element['lat'], $element['lon']))
            ->map(fn (array $element) => $this->mapElement($element, $countryCode))
            ->values()
            ->all();
    }

    private function request(string $query, string $countryCode): ?Response
    {
        foreach (self::ENDPOINTS as $endpoint) {
            $response = $this->requestEndpoint($endpoint, $query, $countryCode);

            if ($response) {
                return $response;
            }
        }

        Log::error('Overpass request failed on all endpoints', [
            'country'   => $countryCode,
            'endpoints' => self::ENDPOINTS,
        ]);

        return null;
    }

    private function requestEndpoint(string $endpoint, string $query, string $countryCode, int $attempt = 1): ?Response
    {
        try {
            $response = Http::withHeaders([
                    'User-Agent' => 'izisol-fuel-sync/1.0 (contact: sanjarbek@izisol.uz)',
                    'Accept'     => '*/*',
                ])
                ->connectTimeout(10)
                ->timeout(200)
                ->get($endpoint, ['data' => $query]);
        } catch (\Throwable $e) {
            Log::warning('Overpass request threw an exception', [
                'endpoint' => $endpoint,
                'country'  => $countryCode,
                'attempt'  => $attempt,
                'message'  => $e->getMessage(),
            ]);

            $response = null;
        }

        if ($response?->successful()) {
            return $response;
        }

        $retryable = $response === null || in_array($response->status(), self::RETRYABLE_STATUSES, true);

        if ($retryable && $attempt < self::MAX_ATTEMPTS_PER_ENDPOINT) {
            sleep(3);

            return $this->requestEndpoint($endpoint, $query, $countryCode, $attempt + 1);
        }

        Log::warning('Overpass endpoint failed, trying next mirror', [
            'endpoint' => $endpoint,
            'country'  => $countryCode,
            'attempt'  => $attempt,
            'status'   => $response?->status(),
        ]);

        return null;
    }

    private function mapElement(array $element, string $countryCode): array
    {
        $tags = $element['tags'] ?? [];

        return [
            'source'       => 'osm',
            'source_id'    => (string) $element['id'],
            'name'         => $tags['name'] ?? null,
            'brand'        => $tags['brand'] ?? null,
            'country_code' => $countryCode,
            'latitude'     => $element['lat'],
            'longitude'    => $element['lon'],
            'address'      => $this->buildAddress($tags),
            'fuel_types'   => $this->extractFuelTypes($tags),
        ];
    }

    private function buildAddress(array $tags): ?string
    {
        $parts = array_filter([
            $tags['addr:street'] ?? null,
            $tags['addr:housenumber'] ?? null,
            $tags['addr:city'] ?? null,
        ]);

        return $parts ? implode(', ', $parts) : null;
    }

    private function extractFuelTypes(array $tags): array
    {
        $types = [];

        foreach ($tags as $key => $value) {
            if (str_starts_with($key, 'fuel:') && $value === 'yes') {
                $types[] = strtolower(substr($key, 5));
            }
        }

        return $types;
    }
}
