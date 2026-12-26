<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Application\Queries\GetAllRolesQuery;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Get All Roles Handler
 * 
 * Handles the GetAllRolesQuery.
 */
class GetAllRolesHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository
    ) {}

    /**
     * @return array<RoleDTO>
     */
    public function handle(GetAllRolesQuery $query): array
    {
        // Use context-aware method if context is provided, otherwise use legacy method
        if ($query->context !== null) {
            $roles = $this->roleRepository->allForContext($query->context);
        } elseif ($query->guardName !== null) {
            // Legacy support: create context from guard
            $context = AuthContext::fromGuard($query->guardName);
            $roles = $this->roleRepository->allForContext($context);
        } else {
            // Backward compatibility: use default context
            $roles = $this->roleRepository->all();
        }

        return array_map(
            fn($role) => RoleDTO::fromEntity($role),
            $roles
        );
    }
}

