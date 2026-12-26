<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Commands;

/**
 * Sync Role Permissions Command
 * 
 * Command for syncing permissions to a role.
 */
final class SyncRolePermissionsCommand
{
    /**
     * @param string $roleId
     * @param array<string> $permissionNames
     * @param bool $isSystemBypass
     */
    public function __construct(
        public readonly string $roleId,
        public readonly array $permissionNames,
        public readonly bool $isSystemBypass = false
    ) {}
}
