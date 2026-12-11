<?php

namespace App\Repositories\Load;

use DB;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LoadRepository
{
    /** Zanjeer CRM client; URL and token come from .env (ZANJEER_API_URL, ZANJEER_API_TOKEN). */
    private function crm(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.zanjeer.url'), '/').'/')
            ->timeout(15)
            ->withToken((string) config('services.zanjeer.token'))
            ->acceptJson();
    }

    public function getLoadsFromApi(int $page)
    {
        try {

            $response = $this->crm()->get('queries', [
                    'include' => 'shipment_type,operations.user.auth,addresses',
                    'sort' => '-id',
                    'page' => $page,
                ]);

            if ($response->successful()) {

                $json = $response->json();

                return collect($json['data']['data'] ?? []);

            }

            Log::error('Load API error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return collect();

        } catch (\Throwable $e) {

            Log::error('Load API exception', [
                'message' => $e->getMessage()
            ]);

            return collect();
        }
    }

    public function getLatest10ActiveLoadsFrom()
    {
        try {

            $response = $this->crm()->get('queries', [
                    'include' => 'shipment_type,operations.user.auth,sales,addresses',
                    'per_page' => 100,
                    'sort' => '-id'
                ]);

            if ($response->successful()) {

                $json = $response->json();

                // 🔥 REAL DATA SHU YERDA
                return collect($json['data']['data'] ?? [])->take(10);
            }

            Log::error('Load API error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return collect();

        } catch (\Throwable $e) {

            Log::error('Load API exception', [
                'message' => $e->getMessage()
            ]);

            return collect();
        }
    }


    /**
     * @throws ConnectionException
     */
    public function nearestQueries(): \Illuminate\Support\Collection
    {
        $response = $this->crm()->get('queries', [
                'include' => 'shipment_type,operations.user.auth,sales,addresses',
                'per_page' => 100,
                'sort' => '-id'
            ]);

        if (!$response->successful()) {
            throw new HttpException(502, 'CRM API error');
        }

        return collect($response->json('data.data'));
    }


    /**
     * One page of EGS (Zanjeer CRM) loads together with the CRM's own pagination,
     * optionally narrowed by cargo name (the CRM's `filter[cargo_name]`).
     * Throws when the CRM is unreachable, so callers can tell "no loads" from "no answer".
     */
    public function paginateLoads(int $page, ?string $search = null, ?int $perPage = null): LengthAwarePaginator
    {
        try {
            $response = $this->crm()->get('queries', array_filter([
                    'include' => 'shipment_type,operations.user.auth,addresses',
                    'sort' => '-id',
                    'page' => $page,
                    'per_page' => $perPage,
                    'filter' => $search ? ['cargo_name' => $search] : null,
                ]));
        } catch (\Throwable $e) {
            Log::error('Load API exception', ['message' => $e->getMessage()]);
            throw new HttpException(502, 'EGS loads are unavailable right now');
        }

        if (! $response->successful()) {
            Log::error('Load API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new HttpException(502, 'EGS loads are unavailable right now');
        }

        $data = $response->json('data') ?? [];
        $items = $data['data'] ?? [];

        return new LengthAwarePaginator(
            $items,
            (int) ($data['total'] ?? count($items)),
            max(1, (int) ($data['per_page'] ?? count($items))),
            (int) ($data['current_page'] ?? $page),
        );
    }

    public function findQueriesByCorgoId($corgoId)
    {
        return DB::connection('egs')->table('queries')->where('id', $corgoId)->first();
    }
}
