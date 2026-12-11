<?php

namespace App\Infrastructure\Standalone;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Something only IziDriver's drivers do (upload a document, share a position), asked of a standalone IziCarrier. */
class NeedsIziDriver extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Not available without IziDriver.',
        ], 404);
    }
}
