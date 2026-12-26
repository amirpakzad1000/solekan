<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Application\Queries\GetRoleByIdQuery;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNotFoundException;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;

/**
 * Get Role By ID Handler
 * 
 * Handles the GetRoleByIdQuery.
 */
class GetRoleByIdHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository
    ) {}

    public function handle(GetRoleByIdQuery $query): RoleDTO
    {
        $role = $this->roleRepository->findById($query->roleId);
        
        if (!$role) {
            throw RoleNotFoundException::byId($query->roleId);
        }

        return RoleDTO::fromEntity($role);
    }
}

