<?php

namespace Database\Seeders;

use App\Domain\Carrier\Access\CarrierFeature;
use App\Domain\Carrier\Models\CarrierPackage;
use Illuminate\Database\Seeder;

/**
 * The two starting packages. "To'liq" (everything) is the default one, so
 * carriers that existed before packages keep seeing every page. Safe to run
 * again: packages are matched by name and an admin's later edits are kept.
 */
class CarrierPackageSeeder extends Seeder
{
    public function run(): void
    {
        CarrierPackage::query()->firstOrCreate(['name' => 'Asosiy'], [
            'description' => "Ishga olish, xodimlar, transport va yo'l ma'lumotlari",
            'features' => CarrierFeature::normalize([
                CarrierFeature::Vacancies,
                CarrierFeature::Applications,
                CarrierFeature::Employees,
                CarrierFeature::Vehicles,
                CarrierFeature::Checkpoints,
                CarrierFeature::FuelStations,
                CarrierFeature::Parkings,
                CarrierFeature::Chat,
                CarrierFeature::Reviews,
            ]),
            'is_default' => false,
        ]);

        $full = CarrierPackage::query()->firstOrCreate(['name' => "To'liq"], [
            'description' => 'Barcha sahifalar',
            'features' => CarrierFeature::values(),
            'is_default' => ! CarrierPackage::query()->default()->exists(),
        ]);

        if (! CarrierPackage::query()->default()->exists()) {
            $full->update(['is_default' => true]);
        }
    }
}
