<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

/**
 * RoleUpdated Domain Event
 * 
 * Fired when a role is updated.
 */
class RoleUpdated
{
    public function __construct(
        public readonly string $roleId,
        public readonly string $roleName,
        public readonly array $changedFields = []
    ) {}
}

