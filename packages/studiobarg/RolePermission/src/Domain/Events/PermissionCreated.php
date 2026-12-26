<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

/**
 * PermissionCreated Domain Event
 * 
 * Fired when a new permission is created.
 */
class PermissionCreated
{
    public function __construct(
        public readonly string $permissionId,
        public readonly string $permissionName,
        public readonly string $guardName
    ) {}
}

