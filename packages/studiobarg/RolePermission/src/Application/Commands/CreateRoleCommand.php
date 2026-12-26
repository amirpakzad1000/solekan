<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Commands;

use Studiobarg\RolePermission\Application\DTOs\CreateRoleDTO;

/**
 * Create Role Command
 * 
 * Command for creating a new role.
 */
final class CreateRoleCommand
{
    public function __construct(
        public readonly CreateRoleDTO $dto,
        public readonly bool $isSystemBypass = false
    ) {}
}
