<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface;
use Studiobarg\RolePermission\Domain\Entities\Permission as PermissionEntity;
use Studiobarg\RolePermission\Domain\Entities\Role as RoleEntity;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;

/**
 * Role Permission Table Seeder
 *
 * Seeds permissions from PermissionRegistryInterface / config('role-permission')
 * and default roles from config('role-permission.default_roles').
 */
class RolePermissionTableSeeder extends Seeder
{
    public function run(): void
    {
        $guardName = (string) config('role-permission.guard_name', 'web');

        $permissions = PermissionEntity::getAllPermissions();
        if (app()->bound(PermissionRegistryInterface::class)) {
            $registryPermissions = app(PermissionRegistryInterface::class)->all($guardName);
            $permissions = array_values(array_unique(array_merge($permissions, $registryPermissions)));
        }

        $roleDefinitions = config('role-permission.default_roles', RoleEntity::getRoleDefinitions());
        if (!is_array($roleDefinitions) || $roleDefinitions === []) {
            $roleDefinitions = RoleEntity::getRoleDefinitions();
        }

        foreach ($roleDefinitions as $rolePermissions) {
            if (is_array($rolePermissions)) {
                foreach ($rolePermissions as $permName) {
                    if (is_string($permName) && trim($permName) !== '') {
                        $permissions[] = $permName;
                    }
                }
            }
        }
        $permissions = array_values(array_unique($permissions));

        foreach ($permissions as $permissionName) {
            try {
                PermissionModel::firstOrCreate(
                    ['name' => $permissionName, 'guard_name' => $guardName],
                    ['id' => (string) Str::uuid()]
                );
            } catch (\Throwable) {
                // Skip duplicate or race-condition entries safely
            }
        }

        foreach ($roleDefinitions as $roleName => $rolePermissions) {
            try {
                $role = RoleModel::firstOrCreate(
                    ['name' => (string) $roleName, 'guard_name' => $guardName],
                    ['id' => (string) Str::uuid()]
                );

                $permissionNames = is_array($rolePermissions) ? $rolePermissions : [];
                $permissionModels = collect($permissionNames)->map(function ($permissionName) use ($guardName) {
                    try {
                        return PermissionModel::findByName((string) $permissionName, $guardName);
                    } catch (\Throwable) {
                        return null;
                    }
                })->filter();

                $role->syncPermissions($permissionModels);
            } catch (\Throwable $e) {
                $this->command?->warn("Error processing role {$roleName}: " . $e->getMessage());
            }
        }

        $this->command?->info('Roles and permissions seeded successfully.');
    }
}
