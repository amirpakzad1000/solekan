<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\DTOs;

use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;

/**
 * Role DTO
 * 
 * Data Transfer Object for Role representation.
 * Fortifies domain boundaries by utilizing strongly typed Value Objects.
 */
final class RoleDTO
{
    /**
     * @param string $id
     * @param RoleName $name
     * @param GuardName $guardName
     * @param array<string|PermissionName> $permissions
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly RoleName $name,
        public readonly GuardName $guardName,
        public readonly array $permissions,
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null
    ) {}

    /**
     * Create from Domain Entity
     */
    public static function fromEntity(Role $role): self
    {
        return new self(
            id: (string) $role->getId(),
            name: $role->getName(),
            guardName: $role->getGuardName(),
            permissions: $role->getPermissions(),
            createdAt: $role->getCreatedAt()?->format('Y-m-d H:i:s'),
            updatedAt: $role->getUpdatedAt()?->format('Y-m-d H:i:s')
        );
    }

    /**
     * Create from Array (for API/boundary consumption)
     * 
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $name = $data['name'] instanceof RoleName
            ? $data['name']
            : RoleName::fromString((string) $data['name']);

        $guardName = $data['guard_name'] instanceof GuardName
            ? $data['guard_name']
            : GuardName::fromString((string) ($data['guard_name'] ?? GuardName::DEFAULT_GUARD));

        return new self(
            id: (string) ($data['id'] ?? ''),
            name: $name,
            guardName: $guardName,
            permissions: (array) ($data['permissions'] ?? []),
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null
        );
    }

    /**
     * Convert to array with primitive scalars
     * 
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name->getValue(),
            'guard_name' => $this->guardName->getValue(),
            'permissions' => array_map(
                static fn($p) => $p instanceof PermissionName ? $p->getValue() : (string) $p,
                $this->permissions
            ),
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function getName(): RoleName
    {
        return $this->name;
    }

    public function getNameValue(): string
    {
        return $this->name->getValue();
    }

    public function getGuardName(): GuardName
    {
        return $this->guardName;
    }

    public function getGuardNameValue(): string
    {
        return $this->guardName->getValue();
    }

    /**
     * Check if the role has a specific permission
     * 
     * @param string|PermissionName $permissionName
     * @return bool
     */
    public function hasPermissionTo(string|PermissionName $permissionName): bool
    {
        $target = $permissionName instanceof PermissionName ? $permissionName->getValue() : $permissionName;

        foreach ($this->permissions as $permission) {
            $permString = $permission instanceof PermissionName ? $permission->getValue() : (string) $permission;
            if ($permString === $target) {
                return true;
            }
        }

        return false;
    }
}
