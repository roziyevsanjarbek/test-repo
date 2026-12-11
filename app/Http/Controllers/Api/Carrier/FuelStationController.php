<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Contracts\Reference\FuelStations;
use App\Enums\FuelGroup;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FuelStationController extends Controller
{
    public function __construct(private readonly FuelStations $action) {}

    /** Totals per country, fuel group and brand for the page header and charts. */
    public function summary(): JsonResponse
    {
        return $this->success($this->action->summary(), 'Fuel station summary loaded successfully.');
    }

    /** Paged table: ?search, country, fuel, brand; with lat+lng nearest first (radius_km optional). */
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

        $page = $this->action->list($this->normalize($filters));

        return $this->responsePagination(
            $page,
            $page->items(),
            'Fuel stations loaded successfully.'
        );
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

        return $this->success($this->action->map(
            ['south' => $validated['min_lat'], 'north' => $validated['max_lat'], 'west' => $validated['min_lng'], 'east' => $validated['max_lng']],
            (int) ($validated['zoom'] ?? 6),
            $this->normalize($validated),
        ), 'Fuel station map loaded successfully.');
    }

    /** One station with the stations around it. */
    public function show(int $fuelStation): JsonResponse
    {
        return $this->success($this->action->show($fuelStation), 'Fuel station loaded successfully.');
    }

    private function filterRules(): array
    {
        return [
            'country' => ['nullable', 'string', 'size:2'],
            'fuel' => ['nullable', Rule::enum(FuelGroup::class)],
            'brand' => ['nullable', 'string', 'max:100'],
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
        if (isset($filters['per_page'])) {
            $filters['per_page'] = (int) $filters['per_page'];
        }

        return $filters;
    }
}
