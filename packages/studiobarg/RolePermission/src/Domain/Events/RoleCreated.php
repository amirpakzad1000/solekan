<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

/**
 * RoleCreated Domain Event
 * 
 * Fired when a new role is created.
 */
class RoleCreated
{
    public function __construct(
        public readonly string $roleId,
        public readonly string $roleName,
        public readonly string $guardName,
        public readonly array $permissions = []
    ) {}
}

