<?php

namespace App\Domain\Carrier\Actions\Admin;

use App\Domain\Carrier\Access\CarrierFeature;
use App\Domain\Carrier\Models\CarrierPackage;
use App\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;

/**
 * Creates or edits a package. Exactly one package is the default one: making
 * a package default takes the mark from the others, and the default package
 * cannot simply be unmarked — another one has to be made default instead.
 */
class SaveCarrierPackageAction
{
    /**
     * @param  array{name: string, description?: string|null, features: list<string>, is_default?: bool}  $data
     */
    public function execute(?CarrierPackage $package, array $data): CarrierPackage
    {
        return DB::transaction(function () use ($package, $data) {
            $makeDefault = (bool) ($data['is_default'] ?? false);

            if ($package?->is_default && ! $makeDefault) {
                throw new ApiException('carrier_packages.errors.default_required', status: 422);
            }

            $package ??= new CarrierPackage;
            $package->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'features' => CarrierFeature::normalize($data['features']),
                // The first package ever made becomes the default one.
                'is_default' => $makeDefault || ! CarrierPackage::query()->default()->exists(),
            ])->save();

            if ($package->is_default) {
                CarrierPackage::query()->whereKeyNot($package->id)->update(['is_default' => false]);
            }

            return $package->loadCount('carriers');
        });
    }
}
