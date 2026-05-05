<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Authorization\Permissions;
use Illuminate\Database\Seeder;
use ReflectionClass;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $rolePermissions = config('authz.role_permissions', []);

        // Seed all configured role permissions + all declared permission constants
        // so new Flutter/future permissions exist even before assigned to roles.
        $declaredPermissionConstants = array_values(
            (new ReflectionClass(Permissions::class))->getConstants()
        );

        $permissionNames = collect($rolePermissions)
            ->flatten()
            ->merge($declaredPermissionConstants)
            ->filter(fn ($name) => is_string($name) && $name !== '*' && $name !== '')
            ->unique()
            ->values();

        foreach ($permissionNames as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            if (in_array('*', $permissions, true)) {
                $permissionIds = Permission::query()->pluck('id')->all();
            } else {
                $permissionIds = Permission::query()
                    ->whereIn('name', $permissions)
                    ->pluck('id')
                    ->all();
            }

            $role->permissions()->sync($permissionIds);
        }
    }
}

