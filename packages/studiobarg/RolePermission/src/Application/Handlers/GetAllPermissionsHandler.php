<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Studiobarg\RolePermission\Application\DTOs\PermissionDTO;
use Studiobarg\RolePermission\Application\Queries\GetAllPermissionsQuery;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Get All Permissions Handler
 * 
 * Handles the GetAllPermissionsQuery.
 */
class GetAllPermissionsHandler
{
    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository
    ) {}

    /**
     * @return array<PermissionDTO>
     */
    public function handle(GetAllPermissionsQuery $query): array
    {
        // Use context-aware method if context is provided, otherwise use legacy method
        if ($query->context !== null) {
            $permissions = $this->permissionRepository->allForContext($query->context);
        } elseif ($query->guardName !== null) {
            // Legacy support: create context from guard
            $context = AuthContext::fromGuard($query->guardName);
            $permissions = $this->permissionRepository->allForContext($context);
        } else {
            // Backward compatibility: use default context
            $permissions = $this->permissionRepository->all();
        }

        return array_map(
            fn($permission) => PermissionDTO::fromEntity($permission),
            $permissions
        );
    }
}

