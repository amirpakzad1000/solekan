<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Contracts;

use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;

interface PermissionRepositoryInterface
{
    public function findById(string $id): ?Permission;

    public function findByName(PermissionName $name, string $guardName): ?Permission;

    /**
     * @return array<Permission>
     */
    public function all(): array;

    /**
     * @return array<Permission>
     */
    public function allForContext(AuthContext $context): array;

    public function save(Permission $permission): void;

    public function delete(string $id): void;
}
