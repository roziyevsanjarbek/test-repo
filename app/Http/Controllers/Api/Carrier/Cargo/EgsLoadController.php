<?php

namespace App\Http\Controllers\Api\Carrier\Cargo;

use App\Http\Controllers\Controller;
use App\Services\Load\LoadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Loads coming from the EGS (Zanjeer CRM) chain, shown to carriers next to
 * the platform's own cargo market. Read-only: they are taken by calling the
 * EGS operator, not through offers.
 */
class EgsLoadController extends Controller
{
    public function __construct(
        private LoadService $loadService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $loads = $this->loadService->paginateForCarrier(
            $request->integer('page') ?: 1,
            trim((string) $request->input('search')) ?: null,
        );

        return $this->responsePagination($loads, $loads->items());
    }

    /** The newest EGS loads that have a loading point, for the map (same rows as the list). */
    public function map(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return $this->success($this->loadService->mapForCarrier(trim((string) $request->input('search')) ?: null));
    }
}
