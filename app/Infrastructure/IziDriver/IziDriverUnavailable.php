<?php

namespace App\Infrastructure\IziDriver;

use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

/** IziDriver did not answer a call of the internal API, or refused it. */
class IziDriverUnavailable extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    /** A carrier request that needed IziDriver: try again later. */
    public function render(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Service temporarily unavailable'], 503);
    }
}
