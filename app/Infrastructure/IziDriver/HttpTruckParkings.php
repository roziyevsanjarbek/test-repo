<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Reference\TruckParkings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

/** TruckParkings over IziDriver's internal API (D10): IziDriver syncs the parkings. */
class HttpTruckParkings implements TruckParkings
{
    public function __construct(private readonly IziDriverClient $izidriver) {}

    public function summary(): array
    {
        $summary = (array) $this->izidriver->get('reference/parkings/summary');
        // Levels 0–5 go out as an object (TruckParkingsAction): decoded, they became a list.
        if (isset($summary['security_levels'])) {
            $summary['security_levels'] = (object) $summary['security_levels'];
        }

        return $summary;
    }

    public function list(array $filters): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();
        $data = (array) $this->izidriver->get('reference/parkings', [...$filters, 'page' => $page]);

        return new Paginator(
            array_values((array) ($data['items'] ?? [])),
            (int) ($data['total'] ?? 0),
            (int) ($data['per_page'] ?? ($filters['per_page'] ?? 25)),
            (int) ($data['current_page'] ?? $page),
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    public function map(array $bbox, int $zoom, array $filters): array
    {
        return (array) $this->izidriver->get('reference/parkings/map', [...$filters, ...$bbox, 'zoom' => $zoom]);
    }

    public function show(int $parkingId): array
    {
        $data = $this->izidriver->get("reference/parkings/{$parkingId}");

        if (! is_array($data)) {
            throw (new ModelNotFoundException)->setModel('TruckParking', [$parkingId]);
        }

        return $data;
    }
}
