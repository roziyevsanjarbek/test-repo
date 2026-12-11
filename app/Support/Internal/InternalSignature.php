<?php

namespace App\Support\Internal;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * HMAC signature of an internal API request (internal-api.md §1):
 * HMAC-SHA256(secret, METHOD \n path_with_query \n timestamp \n sha256(body)).
 *
 * The caller sends X-Izi-Service, X-Izi-Timestamp and X-Izi-Signature; the
 * receiver recomputes it with that service's secret.
 */
final class InternalSignature
{
    public const SERVICE = 'X-Izi-Service';

    public const TIMESTAMP = 'X-Izi-Timestamp';

    public const SIGNATURE = 'X-Izi-Signature';

    public const DRIVER_ID = 'X-Driver-Id';

    public const ADMIN_ID = 'X-Admin-Id';

    /** The admin's name, rawurlencoded (IziCarrier keeps it in admin_profiles). */
    public const ADMIN_NAME = 'X-Admin-Name';

    public const IDEMPOTENCY_KEY = 'X-Idempotency-Key';

    /** The public root the app called, for links in a gateway answer. */
    public const GATEWAY_BASE = 'X-Gateway-Base';

    public static function sign(string $secret, string $method, string $pathWithQuery, int $timestamp, string $body): string
    {
        $payload = strtoupper($method)."\n".$pathWithQuery."\n".$timestamp."\n".hash('sha256', $body);

        return hash_hmac('sha256', $payload, $secret);
    }

    /**
     * The headers a caller adds to sign one request.
     *
     * @param  string  $pathWithQuery  e.g. /internal/v1/drivers/5?x=1 — exactly as sent
     * @return array<string, string>
     */
    public static function headers(string $service, string $secret, string $method, string $pathWithQuery, string $body = '', ?int $timestamp = null): array
    {
        $timestamp ??= time();

        return [
            self::SERVICE => $service,
            self::TIMESTAMP => (string) $timestamp,
            self::SIGNATURE => self::sign($secret, $method, $pathWithQuery, $timestamp, $body),
        ];
    }

    /**
     * What a request's signature covers as its body. JSON and other bodies: the
     * raw bytes. multipart/form-data: PHP never exposes those bytes, so the
     * form fields and a sha256 of every file instead — the sender computes the
     * same from the request it forwards.
     */
    public static function bodyOf(Request $request): string
    {
        if (! str_starts_with(strtolower((string) $request->header('Content-Type')), 'multipart/form-data')) {
            return $request->getContent();
        }

        return self::multipartBody($request->request->all(), $request->allFiles());
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, UploadedFile|array<mixed>>  $files
     */
    public static function multipartBody(array $fields, array $files): string
    {
        $fields = array_map(fn ($value) => (string) $value, Arr::dot($fields));
        $files = array_map(fn (UploadedFile $file) => hash_file('sha256', $file->getRealPath()), Arr::dot($files));
        ksort($fields);
        ksort($files);

        return json_encode(['fields' => $fields, 'files' => $files], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function matches(string $secret, string $signature, string $method, string $pathWithQuery, int $timestamp, string $body): bool
    {
        return hash_equals(self::sign($secret, $method, $pathWithQuery, $timestamp, $body), $signature);
    }
}
