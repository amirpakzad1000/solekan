<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Commands;

use Studiobarg\RolePermission\Application\DTOs\UpdateRoleDTO;

/**
 * Update Role Command
 * 
 * Command for updating an existing role.
 */
final class UpdateRoleCommand
{
    public function __construct(
        public readonly UpdateRoleDTO $dto,
        public readonly bool $isSystemBypass = false
    ) {}
}
