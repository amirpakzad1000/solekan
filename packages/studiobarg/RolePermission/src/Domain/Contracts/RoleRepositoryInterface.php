<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Contracts;

use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;

interface RoleRepositoryInterface
{
    public function findById(string $id): ?Role;

    public function findByName(RoleName|string $name, string $guardName): ?Role;

    public function findByNameForContext(RoleName|string $name, AuthContext $context): ?Role;

    /**
     * @return array<Role>
     */
    public function all(): array;

    /**
     * @return array<Role>
     */
    public function allForContext(AuthContext $context): array;

    public function save(Role $role): Role;

    public function delete(string $id): void;

    public function syncPermissions(string $roleId, array $permissionNames): void;

    public function nameExistsForContext(RoleName|string $name, AuthContext $context, ?string $excludeId = null): bool;

    public function hasUsers(string $roleId): bool;
}
