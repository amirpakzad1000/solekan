<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Commands;

/**
 * Delete Role Command
 * 
 * Command for deleting a role.
 */
final class DeleteRoleCommand
{
    public function __construct(
        public readonly string $roleId,
        public readonly bool $isSystemBypass = false
    ) {}
}
