<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\DTOs;

use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Update Role DTO
 * 
 * Data Transfer Object for updating an existing role.
 */
final class UpdateRoleDTO
{
    public function __construct(
        public readonly string $id,
        public readonly RoleName $name,
        public readonly array $permissions,
        public readonly GuardName $guardName,
        public readonly ?AuthContext $context = null
    ) {}

    /**
     * Create from array
     * 
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $guardName = $data['guard_name'] instanceof GuardName
            ? $data['guard_name']
            : GuardName::fromString((string) ($data['guard_name'] ?? GuardName::DEFAULT_GUARD));

        $name = $data['name'] instanceof RoleName
            ? $data['name']
            : RoleName::fromString((string) $data['name']);

        $context = $data['context'] ?? null;
        if ($context === null) {
            $context = AuthContext::fromGuard($guardName->getValue());
        }

        return new self(
            id: (string) $data['id'],
            name: $name,
            permissions: (array) ($data['permissions'] ?? []),
            guardName: $guardName,
            context: $context
        );
    }

    public function getNameValue(): string
    {
        return $this->name->getValue();
    }

    public function getGuardNameValue(): string
    {
        return $this->guardName->getValue();
    }
}
