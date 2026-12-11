<?php

namespace App\Support\Split;

use Illuminate\Http\JsonResponse;

/**
 * Stands in for a controller the other project has (SplitRoutes): IziDriver
 * keeps the app's carrier endpoints only for the gateway to forward. Reached
 * only when the gateway is off (CARRIER_GATEWAY=inline in a fork).
 */
final class ServedElsewhere
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Service temporarily unavailable'], 503);
    }
}
