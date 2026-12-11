<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Carrier\Actions\GetCarrierDashboardAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    /** The carrier's home page. ?days=7|30|90 (default 30) sets the period the totals cover. */
    public function index(Request $request, GetCarrierDashboardAction $action): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', Rule::in(GetCarrierDashboardAction::PERIODS)],
        ]);

        return $this->success(
            $action->execute($request->user('carrier'), (int) ($validated['days'] ?? 30)),
            'Dashboard loaded successfully.'
        );
    }
}
