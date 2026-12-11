<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\DataSources\DataSource;
use App\Domain\Carrier\Admin\DataSources\DataSourceRun;
use App\Domain\Carrier\Admin\DataSources\RefreshDataSource;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Section 9 (standalone only): the outside data IziCarrier keeps itself —
 * when it last changed, how the last refreshes went, and a refresh button.
 */
class DataSourceController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->success(array_map(function (DataSource $source) {
            $last = $this->runs($source)->first();

            return [
                'key' => $source->value,
                'available' => $source->available(),
                'last_data_at' => $source->lastDataAt(),
                'running' => $this->running($source),
                'last_run' => $last?->toPanel(),
                'last_success_at' => $this->runs($source)->where('status', DataSourceRun::SUCCEEDED)->value('finished_at')?->format('Y-m-d H:i:s'),
            ];
        }, DataSource::cases()));
    }

    public function history(Request $request, string $source): JsonResponse
    {
        $page = $this->runs($this->source($source))->paginate(min(100, $request->integer('per_page') ?: 20));

        return $this->responsePagination($page, collect($page->items())->map(fn (DataSourceRun $run) => $run->toPanel()));
    }

    public function refresh(Request $request, string $source): JsonResponse
    {
        $source = $this->source($source);
        if (! $source->available()) {
            throw new ApiException('response.carrier_admin.source_unavailable', [], 422);
        }
        if ($this->running($source)) {
            throw new ApiException('response.carrier_admin.source_already_running', [], 409);
        }

        $admin = $request->user();
        $run = DataSourceRun::query()->create([
            'source' => $source->value,
            'status' => DataSourceRun::RUNNING,
            'carrier_admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'started_at' => now(),
        ]);
        AuditLog::record('data_source.refreshed', $run, ['source' => $source->value]);
        RefreshDataSource::dispatch($run->id);

        return $this->success($run->refresh()->toPanel(), 'carrier_admin.done.refresh_started', 202);
    }

    private function runs(DataSource $source): Builder
    {
        return DataSourceRun::of($source);
    }

    private function source(string $key): DataSource
    {
        return DataSource::tryFrom($key) ?? abort(404);
    }

    private function running(DataSource $source): bool
    {
        return DataSourceRun::isRunning($source);
    }
}
