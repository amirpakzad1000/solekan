<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Application\Queries\GetRoleByNameQuery;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNotFoundException;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;

/**
 * Get Role By Name Handler
 * 
 * Handles the GetRoleByNameQuery.
 */
class GetRoleByNameHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository
    ) {}

    public function handle(GetRoleByNameQuery $query): RoleDTO
    {
        $role = $this->roleRepository->findByName($query->name, $query->guardName);
        
        if (!$role) {
            throw RoleNotFoundException::byName($query->name, $query->guardName);
        }

        return RoleDTO::fromEntity($role);
    }
}

