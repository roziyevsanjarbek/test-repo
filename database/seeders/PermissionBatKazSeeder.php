<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionBatKazSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'bakat-kazavajuli.view',
            'bakat-kazavajuli.approve',
            'bakat-kazavajuli.reject',
            'service.price.update',
            'service.price.view',
            'admin.profile.update',
            'admin.profile.view',
            'permission.view',
            'permission.update',

        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'admin',
            ]);
        }
    }
}
