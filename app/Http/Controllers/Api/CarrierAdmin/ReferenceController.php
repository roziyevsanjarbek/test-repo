<?php

namespace App\Http\Controllers\Api\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Job\Models\TransportType;
use App\Domain\Job\Models\WorkFormat;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Section 8: the lists carriers pick from — transport types and work formats.
 * Their ids are shared with IziDriver (resumes, the driver app's filters), so
 * connected they are only shown here and change only standalone.
 */
class ReferenceController extends Controller
{
    /** Where each list's ids are used: a used row is switched off, never deleted. */
    private const USED_IN = [
        'transport_type_id' => ['vacancy_transport_type', 'driver_resume_transport_type', 'transport_offers', 'truck_listings', 'cargo_trip_jobs', 'vehicles', 'trip_declarations'],
        'work_format_id' => ['vacancy_work_format', 'driver_resume_work_format'],
    ];

    public function transportTypes(): JsonResponse
    {
        return $this->success(TransportType::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn ($t) => $this->transportType($t)));
    }

    public function storeTransportType(Request $request): JsonResponse
    {
        $data = $this->validateTransportType($request);
        $type = TransportType::query()->create($data);
        // The model is not auto-incrementing (string key), so look the new row up.
        $type = TransportType::query()->where('slug', $data['slug'])->firstOrFail();
        AuditLog::record('transport_type.created', $type, $data);

        return $this->success($this->transportType($type), 'carrier_admin.done.created', 201);
    }

    public function updateTransportType(Request $request, int $id): JsonResponse
    {
        $type = TransportType::query()->findOrFail($id);
        $data = $this->validateTransportType($request, $type);
        $type->update($data);
        AuditLog::record('transport_type.updated', $type, $data);

        return $this->success($this->transportType($type->refresh()), 'carrier_admin.done.updated');
    }

    public function destroyTransportType(int $id): JsonResponse
    {
        $type = TransportType::query()->findOrFail($id);
        $this->refuseIfUsed('transport_type_id', $type->id);
        $type->delete();
        AuditLog::record('transport_type.deleted', $type, ['slug' => $type->slug]);

        return $this->success(null, 'carrier_admin.done.deleted');
    }

    public function workFormats(): JsonResponse
    {
        return $this->success(WorkFormat::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn ($f) => $this->workFormat($f)));
    }

    public function storeWorkFormat(Request $request): JsonResponse
    {
        $data = $this->validateWorkFormat($request);
        $format = WorkFormat::query()->create($data);
        AuditLog::record('work_format.created', $format, $data);

        return $this->success($this->workFormat($format->refresh()), 'carrier_admin.done.created', 201);
    }

    public function updateWorkFormat(Request $request, int $id): JsonResponse
    {
        $format = WorkFormat::query()->findOrFail($id);
        $data = $this->validateWorkFormat($request, $format);
        $format->update($data);
        AuditLog::record('work_format.updated', $format, $data);

        return $this->success($this->workFormat($format->refresh()), 'carrier_admin.done.updated');
    }

    public function destroyWorkFormat(int $id): JsonResponse
    {
        $format = WorkFormat::query()->findOrFail($id);
        $this->refuseIfUsed('work_format_id', $format->id);
        $format->delete();
        AuditLog::record('work_format.deleted', $format, ['name_key' => $format->name_key]);

        return $this->success(null, 'carrier_admin.done.deleted');
    }

    private function validateTransportType(Request $request, ?TransportType $type = null): array
    {
        $required = $type ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:255'],
            'name_ru' => ['sometimes', 'nullable', 'string', 'max:255'],
            'slug' => [$required, 'string', 'max:255', 'alpha_dash', Rule::unique('transport_types', 'slug')->ignore($type?->id)],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'tonnage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'volume' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'length' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'width' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'height' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'image_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'translations' => ['sometimes', 'nullable', 'array:uz,ru,en'],
            'translations.*' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function validateWorkFormat(Request $request, ?WorkFormat $format = null): array
    {
        return $request->validate([
            'name_key' => [$format ? 'sometimes' : 'required', 'string', 'max:255', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('work_formats', 'name_key')->ignore($format?->id)],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'meta' => ['sometimes', 'nullable', 'array'],
        ]);
    }

    private function refuseIfUsed(string $column, int $id): void
    {
        foreach (self::USED_IN[$column] as $table) {
            if (Schema::hasColumn($table, $column) && DB::table($table)->where($column, $id)->exists()) {
                throw new ApiException('response.carrier_admin.reference_in_use', ['table' => $table], 422);
            }
        }
    }

    private function transportType(TransportType $type): array
    {
        return $type->only(['id', 'name', 'name_ru', 'slug', 'is_active', 'sort_order', 'tonnage', 'volume', 'length', 'width', 'height', 'image_url', 'translations']);
    }

    private function workFormat(WorkFormat $format): array
    {
        return $format->only(['id', 'name_key', 'sort_order', 'is_active', 'meta']);
    }
}
