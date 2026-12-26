<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Studiobarg\RolePermission\Application\DTOs\PermissionDTO;
use Studiobarg\RolePermission\Application\Queries\GetPermissionByIdQuery;
use Studiobarg\RolePermission\Domain\Exceptions\PermissionNotFoundException;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;

/**
 * Get Permission By ID Handler
 * 
 * Handles the GetPermissionByIdQuery.
 */
class GetPermissionByIdHandler
{
    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository
    ) {}

    public function handle(GetPermissionByIdQuery $query): PermissionDTO
    {
        $permission = $this->permissionRepository->findById($query->permissionId);
        
        if (!$permission) {
            throw PermissionNotFoundException::byId($query->permissionId);
        }

        return PermissionDTO::fromEntity($permission);
    }
}

