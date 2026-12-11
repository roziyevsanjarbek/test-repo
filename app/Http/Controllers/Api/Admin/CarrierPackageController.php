<?php

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Carrier\Access\CarrierFeature;
use App\Domain\Carrier\Actions\Admin\DeleteCarrierPackageAction;
use App\Domain\Carrier\Actions\Admin\SaveCarrierPackageAction;
use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Models\CarrierPackage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CarrierPackage\SaveCarrierPackageRequest;
use App\Http\Resources\Carrier\CarrierPackageResource;
use Illuminate\Http\JsonResponse;

/** Packages: named sets of carrier panel pages (future tariff plans). */
class CarrierPackageController extends Controller
{
    public function index(): JsonResponse
    {
        $packages = CarrierPackage::query()->withCount('carriers')->orderByDesc('is_default')->orderBy('name')->get();

        return $this->success([
            'packages' => CarrierPackageResource::collection($packages),
            // Every page that can be switched on or off, in menu order.
            'features' => CarrierFeature::available(),
        ]);
    }

    public function store(SaveCarrierPackageRequest $request, SaveCarrierPackageAction $action): JsonResponse
    {
        $package = $action->execute(null, $request->validated());
        AuditLog::ifCarrierAdmin('package.created', $package, $request->validated());

        return $this->success(new CarrierPackageResource($package), 'carrier_packages.done.created', 201);
    }

    public function update(SaveCarrierPackageRequest $request, CarrierPackage $package, SaveCarrierPackageAction $action): JsonResponse
    {
        $package = $action->execute($package, $request->validated());
        AuditLog::ifCarrierAdmin('package.updated', $package, $request->validated());

        return $this->success(new CarrierPackageResource($package), 'carrier_packages.done.updated');
    }

    public function destroy(CarrierPackage $package, DeleteCarrierPackageAction $action): JsonResponse
    {
        $action->execute($package);
        AuditLog::ifCarrierAdmin('package.deleted', $package, ['name' => $package->name]);

        return $this->success(null, 'carrier_packages.done.deleted');
    }
}
