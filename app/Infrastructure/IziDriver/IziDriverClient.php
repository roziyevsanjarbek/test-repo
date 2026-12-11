<?php

namespace App\Infrastructure\IziDriver;

use App\Support\Internal\InternalClient;
use App\Support\Internal\InternalSignature;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * IziCarrier's signed calls to IziDriver's /internal/v1 (internal-api.md §2),
 * signed as izicarrier. Answers the `data` of a 2xx answer, null for 404;
 * anything else is IziDriverUnavailable.
 */
class IziDriverClient
{
    public const SERVICE = 'izicarrier';

    public function __construct(private readonly InternalClient $client) {}

    public function get(string $path, array $query = []): mixed
    {
        return $this->call('GET', $path.($query === [] ? '' : '?'.http_build_query($query)), []);
    }

    /** @param  string|null  $idempotencyKey  the same key for every retry of one write */
    public function post(string $path, array $data = [], ?string $idempotencyKey = null): mixed
    {
        return $this->call('POST', $path, $data, [], $idempotencyKey ?? (string) Str::uuid());
    }

    /** @param  array<string, UploadedFile>  $files */
    public function upload(string $path, array $fields, array $files): mixed
    {
        return $this->call('POST', $path, $fields, $files, (string) Str::uuid());
    }

    private function call(string $method, string $path, array $data, array $files = [], ?string $idempotencyKey = null): mixed
    {
        $path = '/internal/v1/'.ltrim($path, '/');
        $headers = $idempotencyKey !== null ? [InternalSignature::IDEMPOTENCY_KEY => $idempotencyKey] : [];

        try {
            $answer = $this->client->send(
                (string) config('internal.driver_transport', 'http'),
                (string) config('internal.driver_url'),
                $method,
                $path,
                $data,
                $headers,
                self::SERVICE,
                $files,
            );
        } catch (ConnectionException $e) {
            Log::warning('IziDriver unreachable', ['path' => $path, 'error' => $e->getMessage()]);

            throw new IziDriverUnavailable("IziDriver unreachable: {$method} {$path}", null, $e);
        }

        if ($answer['status'] === 404) {
            return null;
        }

        if ($answer['status'] < 200 || $answer['status'] >= 300) {
            Log::warning('IziDriver refused a call', ['path' => $path, 'status' => $answer['status'], 'body' => mb_substr($answer['body'], 0, 500)]);

            throw new IziDriverUnavailable("IziDriver answered {$answer['status']}: {$method} {$path}", $answer['status']);
        }

        $json = json_decode($answer['body'], true);

        return is_array($json) ? ($json['data'] ?? null) : null;
    }
}
