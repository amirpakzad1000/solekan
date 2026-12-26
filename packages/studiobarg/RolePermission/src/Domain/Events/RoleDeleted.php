<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

/**
 * RoleDeleted Domain Event
 * 
 * Fired when a role is deleted.
 */
class RoleDeleted
{
    public function __construct(
        public readonly string $roleId,
        public readonly string $roleName
    ) {}
}

