<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Contracts\Reference\TruckParkings;
use App\Domain\Parking\Enums\ParkingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Truck parkings (IRU TRANSPark) on the carrier panel, read-only. IziDriver
 * keeps them (TruckParkings: this database in the monolith, IziDriver's
 * internal API after the split); drivers have Api\Shared\TruckParkingController.
 */
class TruckParkingController extends Controller
{
    public function __construct(private readonly TruckParkings $parkings) {}

    /** Totals per country, service and security level. */
    public function summary(): JsonResponse
    {
        return $this->success($this->parkings->summary(), 'Parking summary loaded successfully.');
    }

    /** Paged list: ?search, country, services[], min_security, min_comfort; with lat+lng nearest first (radius_km optional). */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            ...$this->filterRules(),
            'search' => ['nullable', 'string', 'max:100'],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:2000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->parkings->list($this->normalize($filters));

        return $this->responsePagination($page, $page->items(), 'Parkings loaded successfully.');
    }

    /** Clustered points inside the visible map area. */
    public function map(Request $request): JsonResponse
    {
        $validated = $request->validate([
            ...$this->filterRules(),
            'min_lat' => ['required', 'numeric', 'between:-90,90'],
            'max_lat' => ['required', 'numeric', 'between:-90,90', 'gte:min_lat'],
            'min_lng' => ['required', 'numeric', 'between:-180,180'],
            'max_lng' => ['required', 'numeric', 'between:-180,180', 'gte:min_lng'],
            'zoom' => ['nullable', 'integer', 'between:0,20'],
        ]);

        return $this->success($this->parkings->map(
            ['south' => $validated['min_lat'], 'north' => $validated['max_lat'], 'west' => $validated['min_lng'], 'east' => $validated['max_lng']],
            (int) ($validated['zoom'] ?? 6),
            $this->normalize($validated),
        ), 'Parking map loaded successfully.');
    }

    /** One parking with the parkings around it. */
    public function show(int $truckParking): JsonResponse
    {
        return $this->success($this->parkings->show($truckParking), 'Parking loaded successfully.');
    }

    private function filterRules(): array
    {
        return [
            'country' => ['nullable', 'string', 'size:2'],
            'services' => ['nullable', 'array', 'max:13'],
            'services.*' => ['string', Rule::enum(ParkingService::class)],
            'min_security' => ['nullable', 'integer', 'between:1,5'],
            'min_comfort' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    private function normalize(array $filters): array
    {
        if (isset($filters['country'])) {
            $filters['country'] = strtoupper($filters['country']);
        }
        foreach (['lat', 'lng', 'radius_km'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (float) $filters[$key];
            }
        }
        foreach (['per_page', 'min_security', 'min_comfort'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (int) $filters[$key];
            }
        }

        return $filters;
    }
}
