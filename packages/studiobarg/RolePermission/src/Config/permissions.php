<?php

declare(strict_types=1);

use Studiobarg\RolePermission\Domain\Entities\Permission;

return [
    /*
    |--------------------------------------------------------------------------
    | Core Permission Keys Mapping
    |--------------------------------------------------------------------------
    | Host modules register their own permissions via PermissionRegistryInterface
    | and config('role-permission.permissions').
    */
    'super_admin'             => Permission::PERMISSION_SUPER_ADMIN,
    'manage_role_permissions' => Permission::PERMISSION_MANAGE_ROLE_PERMISSION,
];
