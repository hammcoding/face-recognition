<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'manage-users',
            'manage-teachers',
            'manage-students',
            'manage-classes',
            'manage-academic-years',
            'view-dashboard',
            'view-reports',
            'verify-attendance',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Create roles and assign existing permissions
        $roleAdmin = Role::findOrCreate('admin', 'web');
        $roleAdmin->givePermissionTo(Permission::all());

        $roleGuru = Role::findOrCreate('guru', 'web');
        $roleGuru->givePermissionTo([
            'view-dashboard',
            'view-reports',
            'verify-attendance',
            'manage-students', // Guru can view and update student list if allowed
        ]);

        $roleSiswa = Role::findOrCreate('siswa', 'web');
        // Students don't have default high-level permissions, they only view their logs.
    }
}
