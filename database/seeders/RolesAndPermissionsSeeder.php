<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'driver.view',
            'driver.update',

            'queue.view',
            'queue.update',
            'queue.approve',
            'queue.reject',

            'kazepi.view',
            'kazepi.update',
            'kazepi.approve',
            'kazepi.reject',

            'uzepi.view',
            'uzepi.update',
            'uzepi.approve',
            'uzepi.reject',

            'insurance.view',
            'insurance.update',
            'insurance.approve',
            'insurance.reject',

            'guarantee.view',
            'guarantee.update',
            'guarantee.approve',
            'guarantee.reject',

            'service.view',
            'service.update',

            'admin.view',
            'admin.create',
            'admin.update',
            'admin.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'admin',
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'admin',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'admin',
        ]);

        $user = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'admin',
        ]);

        // Superadmin hamma permissionga ega
        $superAdmin->syncPermissions(Permission::all());

        // Admin
        $admin->syncPermissions([
            'driver.view',
            'driver.update',

            'queue.view',
            'queue.update',

            'kazepi.view',
            'kazepi.update',

            'uzepi.view',
            'uzepi.update',

            'insurance.view',
            'insurance.update',

            'guarantee.view',
            'guarantee.update',

            'service.view',
            'service.update',
        ]);

        // Viewer
        $user->syncPermissions([
            'driver.view',

            'queue.view',

            'kazepi.view',

            'uzepi.view',

            'insurance.view',

            'guarantee.view',

            'service.view',
        ]);
    }
}
