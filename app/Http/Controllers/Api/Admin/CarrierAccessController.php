<?php

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Carrier\Access\AdminActor;
use App\Domain\Carrier\Actions\Admin\UpdateCarrierAccessAction;
use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Models\Carrier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Carrier\UpdateCarrierAccessRequest;
use App\Http\Resources\Carrier\CarrierAccessLogResource;
use Illuminate\Http\JsonResponse;

/** Which panel pages one carrier sees, and the history of those changes. */
class CarrierAccessController extends Controller
{
    public function show(Carrier $carrier): JsonResponse
    {
        return $this->success($this->access($carrier->load('package')));
    }

    public function update(UpdateCarrierAccessRequest $request, Carrier $carrier, UpdateCarrierAccessAction $action): JsonResponse
    {
        $carrier = $action->execute(
            $carrier,
            AdminActor::of($request->user()),
            $request->validated('package_id'),
            $request->validated('feature_overrides'),
        );
        AuditLog::ifCarrierAdmin('carrier.access_updated', $carrier, $request->validated());

        return $this->success($this->access($carrier), 'carrier_packages.done.access_saved');
    }

    public function logs(Carrier $carrier): JsonResponse
    {
        $logs = $carrier->accessLogs()->latest('id')->paginate(20);

        return $this->responsePagination($logs, CarrierAccessLogResource::collection($logs), 'success');
    }

    private function access(Carrier $carrier): array
    {
        $effective = $carrier->effectivePackage();

        return [
            'package' => $carrier->package ? ['id' => $carrier->package->id, 'name' => $carrier->package->name] : null,
            // The package actually used: the carrier's own or the default one.
            'effective_package' => $effective ? [
                'id' => $effective->id,
                'name' => $effective->name,
                'features' => $effective->featureList(),
            ] : null,
            'feature_overrides' => (object) ($carrier->feature_overrides ?? []),
            'features' => $carrier->features(),
        ];
    }
}
