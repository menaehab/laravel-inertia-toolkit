<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // User Management
            'view_users',
            'add_users',
            'update_users',
            'delete_users',

            // Activity Logs
            'view_activity_logs',

            // Settings
            'view_settings',
            'update_settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
