<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class AdminPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Admins
            'admin.view',
            'admin.create',
            'admin.update',
            'admin.delete',

            // Roles
            'role.view',
            'role.create',
            'role.update',
            'role.delete',
            'role.permissions.view',
            'role.permissions.assign',

            // Profile
            'profile.view',
            'profile.update',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'admin',
            ]);
        }
    }
}
