<?php

namespace Studiobarg\RolePermission\Domain\Services;

use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;

/**
 * RolePermission Domain Service
 * 
 * Contains domain logic for role and permission operations.
 */
class RolePermissionDomainService
{
    public function __construct(
        private RoleRepositoryInterface $roleRepository,
        private PermissionRepositoryInterface $permissionRepository
    ) {
    }

    /**
     * Validate if role name is unique
     * 
     * @param string $name
     * @param string $guardName
     * @param string|null $excludeRoleId
     * @return bool
     */
    public function isRoleNameUnique(string $name, string $guardName = 'web', ?string $excludeRoleId = null): bool
    {
        $existingRole = $this->roleRepository->findByName(RoleName::fromString($name), $guardName);
        
        if ($existingRole === null) {
            return true;
        }

        if ($excludeRoleId !== null && $existingRole->getId() === $excludeRoleId) {
            return true;
        }

        return false;
    }

    /**
     * Validate if permissions exist
     * 
     * @param array<string> $permissionNames
     * @param string $guardName
     * @return array<string> Array of invalid permission names
     */
    public function validatePermissions(array $permissionNames, string $guardName = 'web'): array
    {
        $invalidPermissions = [];

        foreach ($permissionNames as $permissionName) {
            $permission = $this->permissionRepository->findByName(PermissionName::fromString($permissionName), $guardName);
            if ($permission === null) {
                $invalidPermissions[] = $permissionName;
            }
        }

        return $invalidPermissions;
    }

    /**
     * Get role with its permissions
     * 
     * @param string $roleId
     * @return Role|null
     */
    public function getRoleWithPermissions(string $roleId): ?Role
    {
        return $this->roleRepository->findById($roleId);
    }

    /**
     * Check if role can be deleted
     * 
     * @param string $roleId
     * @return bool
     */
    public function canDeleteRole(string $roleId): bool
    {
        $role = $this->roleRepository->findById($roleId);
        
        if ($role === null) {
            return false;
        }

        // Business rule: Cannot delete super admin role
        if ($role->getNameValue() === Role::ROLE_SUPER_ADMIN) {
            return false;
        }

        return true;
    }
}

