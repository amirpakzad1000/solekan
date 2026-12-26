<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

/**
 * PermissionDeleted Domain Event
 * 
 * Fired when a permission is deleted.
 */
class PermissionDeleted
{
    public function __construct(
        public readonly string $permissionId,
        public readonly string $permissionName
    ) {}
}

