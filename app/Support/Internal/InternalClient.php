<?php

namespace App\Support\Internal;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * A signed call to the other project's /internal/v1 API, either through this
 * application's own kernel (loopback, the monolith) or over HTTP.
 *
 * JSON by default; with $files a multipart form, signed over its fields and
 * a sha256 of every file (InternalSignature::multipartBody). GET carries no
 * body: put its parameters in $path.
 */
class InternalClient
{
    /**
     * @param  string  $path  e.g. /internal/v1/events — with its query, exactly as sent
     * @param  string  $baseUrl  the other project, for `http`
     * @param  string|null  $as  the service to sign as; default: internal.self
     * @param  array<string, UploadedFile>  $files  sent as multipart/form-data with $data as its fields
     * @return array{status: int, body: string}
     */
    public function send(string $mode, string $baseUrl, string $method, string $path, array $data, array $headers = [], ?string $as = null, array $files = []): array
    {
        $as ??= (string) config('internal.self', 'izidriver');
        $method = strtoupper($method);
        $multipart = $files !== [];
        $body = match (true) {
            $multipart => InternalSignature::multipartBody($data, $files),
            $method === 'GET' => '',
            default => (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        };
        $headers = [
            ...InternalSignature::headers($as, (string) config("internal.secrets.{$as}"), $method, $path, $body),
            'Accept' => 'application/json',
            ...$headers,
        ];

        if ($mode === 'http') {
            $client = Http::baseUrl(rtrim($baseUrl, '/'))
                ->withHeaders($headers)
                ->timeout((int) config($multipart ? 'internal.upload_timeout' : 'internal.timeout', 5));

            if ($multipart) {
                foreach ($files as $name => $file) {
                    $client = $client->attach($name, fopen($file->getRealPath(), 'r'), $file->getClientOriginalName());
                }
                $fields = [];
                foreach (Arr::dot($data) as $name => $value) {
                    $fields[] = ['name' => self::fieldName((string) $name), 'contents' => (string) $value];
                }
                $response = $client->asMultipart()->send($method, $path, ['multipart' => $fields]);
            } else {
                $response = $method === 'GET'
                    ? $client->send($method, $path)
                    : $client->withBody($body, 'application/json')->send($method, $path);
            }

            return ['status' => $response->status(), 'body' => $response->body()];
        }

        $server = [
            'CONTENT_TYPE' => $multipart ? 'multipart/form-data; boundary=izi-internal' : 'application/json',
            'REMOTE_ADDR' => '127.0.0.1',
        ];
        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }

        $response = Loopback::handle($multipart
            ? Request::create($path, $method, $data, [], $files, $server)
            : Request::create($path, $method, [], [], [], $server, $body));

        return ['status' => $response->getStatusCode(), 'body' => (string) $response->getContent()];
    }

    /** a.0 → a[0] */
    private static function fieldName(string $dotted): string
    {
        $parts = explode('.', $dotted);

        return array_shift($parts).implode('', array_map(fn ($p) => "[{$p}]", $parts));
    }
}
