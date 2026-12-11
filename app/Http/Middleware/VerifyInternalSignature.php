<?php

namespace App\Http\Middleware;

use App\Support\Internal\InternalSignature;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /internal/v1/*: the request must be signed by one of the allowed
 * services (internal:izidriver), within max_skew seconds. A write carrying
 * X-Idempotency-Key is answered once; a repeat gets the stored answer.
 *
 * Network-level protection (nginx: /internal only from 127.0.0.1) comes on
 * top of this, not instead of it.
 */
class VerifyInternalSignature
{
    public function handle(Request $request, Closure $next, string ...$allowed): Response
    {
        $service = (string) $request->header(InternalSignature::SERVICE);
        $timestamp = $request->header(InternalSignature::TIMESTAMP);
        $signature = (string) $request->header(InternalSignature::SIGNATURE);
        $secret = config("internal.secrets.{$service}");

        $valid = $service !== ''
            && ($allowed === [] || in_array($service, $allowed, true))
            && is_string($secret) && $secret !== ''
            && is_numeric($timestamp)
            && abs(time() - (int) $timestamp) <= (int) config('internal.max_skew', 300)
            && InternalSignature::matches($secret, $signature, $request->method(), $request->getRequestUri(), (int) $timestamp, InternalSignature::bodyOf($request));

        if (! $valid) {
            return response()->json(['success' => false, 'message' => 'Invalid internal signature'], 401);
        }

        $key = $request->header(InternalSignature::IDEMPOTENCY_KEY);
        if (! $key || $request->isMethodSafe()) {
            return $next($request);
        }

        $cacheKey = 'internal:idempotency:'.$service.':'.hash('sha256', $key);
        if ($stored = Cache::get($cacheKey)) {
            return response($stored['body'], $stored['status'], $stored['headers'] + ['X-Idempotent-Replay' => 'true']);
        }

        $response = $next($request);
        if ($response->getStatusCode() < 500) {
            Cache::put($cacheKey, [
                'status' => $response->getStatusCode(),
                'body' => $response->getContent(),
                'headers' => ['Content-Type' => $response->headers->get('Content-Type', 'application/json')],
            ], (int) config('internal.idempotency_ttl', 86400));
        }

        return $response;
    }
}
