<?php

namespace App\Http\Controllers\Api\Carrier;

use App\Domain\Driver\Actions\VehicleServiceRecordAction;
use App\Domain\Driver\Enums\ServiceType;
use App\Domain\Driver\Models\Vehicle;
use App\Domain\Driver\Models\VehicleServiceRecord;
use App\Domain\Driver\Support\VehicleServiceSummary;
use App\Http\Controllers\Controller;
use App\Http\Requests\Carrier\VehicleService\StoreVehicleServiceRecordRequest;
use App\Http\Requests\Carrier\VehicleService\UpdateVehicleServiceRecordRequest;
use App\Http\Resources\Carrier\VehicleServiceRecordResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The carrier's service log: oil, tires, repairs and inspections of its own
 * vehicles. Another carrier's vehicle or record is a 404.
 */
class VehicleServiceController extends Controller
{
    private const WITH = ['items', 'attachments', 'currency'];

    public function __construct(
        private readonly VehicleServiceRecordAction $action,
        private readonly VehicleServiceSummary $summary,
    ) {}

    /** One vehicle's log, newest first; ?type= narrows it. */
    public function index(Request $request, int $vehicle): JsonResponse
    {
        $vehicle = $this->vehicle($request, $vehicle);
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(ServiceType::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $vehicle->serviceRecords()
            ->with(self::WITH)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);

        return $this->responsePagination($page, VehicleServiceRecordResource::collection($page->items()), 'Service records loaded successfully.');
    }

    public function store(StoreVehicleServiceRecordRequest $request, int $vehicle): JsonResponse
    {
        $record = $this->action->create($this->vehicle($request, $vehicle), $request->safe()->except('files'), $request->file('files', []));

        return $this->success(new VehicleServiceRecordResource($record->load(self::WITH)), 'Service record created successfully.', 201);
    }

    /**
     * Where the vehicle stands (latest oil / tires / inspection with what's
     * left until the next, open and last repair) and its all-time totals.
     */
    public function summary(Request $request, int $vehicle): JsonResponse
    {
        $vehicle = $this->vehicle($request, $vehicle);

        $counts = $vehicle->serviceRecords()->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');
        $costs = DB::table('vehicle_service_records as r')
            ->join('currencies as c', 'c.id', '=', 'r.currency_id')
            ->where('r.vehicle_id', $vehicle->id)
            ->whereNotNull('r.cost')
            ->selectRaw('c.code as currency, SUM(r.cost) as amount')
            ->groupBy('c.code')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($row) => ['currency' => $row->currency, 'amount' => (float) $row->amount]);

        return $this->success([
            'vehicle' => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'mileage' => $vehicle->mileage !== null ? (int) $vehicle->mileage : null,
                'status' => $vehicle->status->value,
            ],
            ...$this->summary->forVehicle($vehicle),
            'counts' => collect(ServiceType::cases())->mapWithKeys(fn ($t) => [$t->value => (int) $counts->get($t->value, 0)])->all(),
            'costs' => $costs->all(),
        ], 'Service summary loaded successfully.');
    }

    /** The whole fleet's log: ?type, vehicle_id, search (plate / place / notes). */
    public function fleet(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(ServiceType::class)],
            'vehicle_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->records($request)
            ->with([...self::WITH, 'vehicle:id,plate_number,brand,model,deleted_at'])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['vehicle_id'] ?? null, fn ($q, $id) => $q->where('vehicle_id', $id))
            ->when(trim((string) ($filters['search'] ?? '')), function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w
                    ->where('service_place', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereHas('vehicle', fn ($v) => $v->withTrashed()->where('plate_number', 'like', $like)));
            })
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);

        return $this->responsePagination($page, VehicleServiceRecordResource::collection($page->items()), 'Service records loaded successfully.');
    }

    /** Jobs overdue or due soon across the fleet, and the vehicles in repair. */
    public function attention(Request $request): JsonResponse
    {
        return $this->success($this->summary->attention($request->user('carrier')), 'Service attention loaded successfully.');
    }

    public function show(Request $request, int $record): JsonResponse
    {
        $record = $this->records($request)->with([...self::WITH, 'vehicle'])->findOrFail($record);

        return $this->success(new VehicleServiceRecordResource($record), 'Service record loaded successfully.');
    }

    public function update(UpdateVehicleServiceRecordRequest $request): JsonResponse
    {
        $record = $this->action->update($request->record(), $request->safe()->except('files'));

        return $this->success(new VehicleServiceRecordResource($record->load(self::WITH)), 'Service record updated successfully.');
    }

    public function destroy(Request $request, int $record): JsonResponse
    {
        $this->action->delete($this->records($request)->findOrFail($record));

        return $this->success(null, 'Service record deleted successfully.');
    }

    public function addFiles(Request $request, int $record): JsonResponse
    {
        $record = $this->records($request)->findOrFail($record);
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.max(1, 10 - $record->attachments()->count())],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
        ]);

        $this->action->addFiles($record, $request->file('files'));

        return $this->success(new VehicleServiceRecordResource($record->load(self::WITH)), 'Files added successfully.');
    }

    public function deleteFile(Request $request, int $record, int $file): JsonResponse
    {
        $record = $this->records($request)->findOrFail($record);
        $this->action->deleteFile($record, $file);

        return $this->success(new VehicleServiceRecordResource($record->load(self::WITH)), 'File deleted successfully.');
    }

    private function vehicle(Request $request, int $id): Vehicle
    {
        return Vehicle::query()->where('carrier_id', $request->user('carrier')->getKey())->findOrFail($id);
    }

    private function records(Request $request): Builder
    {
        return VehicleServiceRecord::query()->where('carrier_id', $request->user('carrier')->getKey());
    }
}
