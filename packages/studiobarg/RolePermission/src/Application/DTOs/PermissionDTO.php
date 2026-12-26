<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\DTOs;

use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;

/**
 * Permission DTO
 * 
 * Data Transfer Object for Permission representation.
 * Fortifies domain boundaries by utilizing strongly typed Value Objects.
 */
final class PermissionDTO
{
    public function __construct(
        public readonly string $id,
        public readonly PermissionName $name,
        public readonly GuardName $guardName,
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null
    ) {}

    /**
     * Create from Domain Entity
     */
    public static function fromEntity(Permission $permission): self
    {
        return new self(
            id: (string) $permission->getId(),
            name: $permission->getName(),
            guardName: $permission->getGuardName(),
            createdAt: $permission->getCreatedAt()?->format('Y-m-d H:i:s'),
            updatedAt: $permission->getUpdatedAt()?->format('Y-m-d H:i:s')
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
        $name = $data['name'] instanceof PermissionName
            ? $data['name']
            : PermissionName::fromString((string) $data['name']);

        $guardName = $data['guard_name'] instanceof GuardName
            ? $data['guard_name']
            : GuardName::fromString((string) ($data['guard_name'] ?? GuardName::DEFAULT_GUARD));

        return new self(
            id: (string) ($data['id'] ?? ''),
            name: $name,
            guardName: $guardName,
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
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function getName(): PermissionName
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
}
