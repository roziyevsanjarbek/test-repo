<?php

namespace App\Http\Controllers\Api\Admin;

use App\Application\DTO\Admin\UpdateCarrierData;
use App\Domain\Carrier\Access\AdminActor;
use App\Domain\Carrier\Actions\Admin\ApproveCarrierAction;
use App\Domain\Carrier\Actions\Admin\DeleteCarrierAction;
use App\Domain\Carrier\Actions\Admin\ListCarriersAction;
use App\Domain\Carrier\Actions\Admin\RejectCarrierAction;
use App\Domain\Carrier\Actions\Admin\UpdateCarrierAction;
use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierActivity;
use App\Domain\Carrier\Models\Carrier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Carrier\ApproveCarrierRequest;
use App\Http\Requests\Admin\Carrier\IndexCarrierRequest;
use App\Http\Requests\Admin\Carrier\RejectCarrierRequest;
use App\Http\Requests\Admin\Carrier\UpdateCarrierRequest;
use App\Http\Resources\Carrier\CarrierResource;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    public function index(
        IndexCarrierRequest $request,
        ListCarriersAction $action,
    ): JsonResponse {
        $carriers = $action->execute($request->validated());

        return $this->responsePagination(
            $carriers,
            CarrierResource::collection($carriers),
            'success'
        );
    }

    public function stats(
        IndexCarrierRequest $request,
        ListCarriersAction $action,
    ): JsonResponse {
        return $this->success($action->stats($request->validated()), 'success');
    }

    public function show(Carrier $carrier): JsonResponse
    {
        return $this->success(
            new CarrierResource(
                $carrier->load(['locations.contacts', 'logo'])->loadCount(['vehicles', 'employees'])
            ),
            'success'
        );
    }

    /** The carrier sheet's "Drivers" tab. */
    public function employees(Carrier $carrier, CarrierActivity $activity): JsonResponse
    {
        return $this->success($activity->employees($carrier), 'success');
    }

    /** The carrier sheet's "Trucks" tab. */
    public function vehicles(Carrier $carrier, CarrierActivity $activity): JsonResponse
    {
        return $this->success($activity->vehicles($carrier), 'success');
    }

    /** The carrier sheet's "History" tab. */
    public function history(Carrier $carrier, CarrierActivity $activity): JsonResponse
    {
        return $this->success($activity->timeline($carrier), 'success');
    }

    public function approve(
        ApproveCarrierRequest $request,
        Carrier $carrier,
        ApproveCarrierAction $action,
    ): JsonResponse {
        $result = $action->execute(
            carrier: $carrier,
            approver: AdminActor::of($request->user()),
        );
        AuditLog::ifCarrierAdmin('carrier.approved', $carrier);

        return $this->success([
            'message' => 'Carrier approved successfully.',
            'carrier' => new CarrierResource(
                $result['carrier']->load(['locations.contacts', 'logo'])
            ),
        ], 'success');
    }

    public function reject(
        RejectCarrierRequest $request,
        Carrier $carrier,
        RejectCarrierAction $action,
    ): JsonResponse {
        $carrier = $action->execute(
            carrier: $carrier,
            approver: AdminActor::of($request->user()),
            reason: $request->validated('reason'),
        );
        AuditLog::ifCarrierAdmin('carrier.rejected', $carrier, ['reason' => $request->validated('reason')]);

        return $this->success(
            new CarrierResource($carrier->load(['locations.contacts', 'logo'])),
            'Carrier rejected successfully.'
        );
    }

    public function destroy(
        Carrier $carrier,
        DeleteCarrierAction $action,
    ): JsonResponse {
        $action->execute($carrier);
        AuditLog::ifCarrierAdmin('carrier.deleted', $carrier, ['company_name' => $carrier->company_name]);

        return $this->success(
            null,
            'Carrier deleted successfully.'
        );
    }

    public function update(
        UpdateCarrierRequest $request,
        Carrier $carrier,
        UpdateCarrierAction $action,
    ): JsonResponse {
        $dto = UpdateCarrierData::fromArray(
            $request->validated(),
            $request->file('logo')
        );

        $carrier = $action->execute($carrier, $dto);
        AuditLog::ifCarrierAdmin('carrier.updated', $carrier, ['fields' => array_keys($request->validated())]);

        return $this->success(
            new CarrierResource($carrier->load(['locations.contacts', 'logo'])),
            'success'
        );
    }
}
