<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

/**
 * PermissionAssignedToRole Domain Event
 * 
 * Fired when permissions are assigned to a role.
 */
class PermissionAssignedToRole
{
    public function __construct(
        public readonly string $roleId,
        public readonly string $roleName,
        public readonly array $permissionIds,
        public readonly array $permissionNames
    ) {}
}

