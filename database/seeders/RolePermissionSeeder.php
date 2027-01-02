<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'organizations.view',
            'organizations.create',
            'organizations.update',

            'brands.view',
            'brands.create',
            'brands.update',

            'branches.view',
            'branches.create',
            'branches.update',

            'users.view',
            'users.create',
            'users.update',
            'users.assign_roles',
            'users.assign_branches',

            'roles.view',
            'roles.create',
            'roles.update',

            'permissions.view',

            'patients.view',
            'patients.create',
            'patients.update',

            'doctors.view',
            'doctors.create',
            'doctors.update',

            'exam_categories.view',
            'exam_categories.create',
            'exam_categories.update',

            'sample_types.view',
            'sample_types.create',
            'sample_types.update',

            'measurement_units.view',
            'measurement_units.create',
            'measurement_units.update',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate('super_admin', 'web')
            ->syncPermissions(Permission::where('guard_name', 'web')->get());
    }
}
