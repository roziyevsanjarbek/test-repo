<?php

namespace Database\Seeders;

use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Domain\Carrier\Admin\CarrierAdminPermission;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions and the super_admin role of IziCarrier's own admins
 * (`carrier_admin` guard). Safe to run again.
 */
class CarrierAdminPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (CarrierAdminPermission::values() as $name) {
            Permission::findOrCreate($name, CarrierAdmin::GUARD);
        }
        Role::findOrCreate(CarrierAdmin::SUPER_ADMIN, CarrierAdmin::GUARD);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
