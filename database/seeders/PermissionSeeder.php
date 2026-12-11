<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'driver-verify.view',
            'driver-verify.approve',
            'driver-verify.reject',
            'chat.view',
            'chat.send',
            'chat.read',
            'russia-queue.view',
            'russia-queue.approve',
            'russia-queue.reject',
            'service-pricing.update',
            'service-pricing.view',
            'carrier.view',
            'carrier.verify',
            'carrier.update',
            'carrier.delete',
            'carrier-package.update',
            'review.view',
            'review.moderate',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'admin',
            ]);
        }

        // RolesAndPermissionsSeeder synced `super_admin` before these existed.
        Role::query()
            ->where(['name' => 'super_admin', 'guard_name' => 'admin'])
            ->first()
            ?->givePermissionTo($permissions);
    }
}
