<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Entities;

use Studiobarg\RolePermission\Domain\Events\PermissionCreated;
use Studiobarg\RolePermission\Domain\Events\PermissionDeleted;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;

/**
 * Permission Entity
 *
 * Pure PHP Domain entity representing a core RBAC Permission.
 * Feature-specific permissions are registered externally via PermissionRegistryInterface.
 */
final class Permission
{
    public const PERMISSION_SUPER_ADMIN = 'super admin';
    public const PERMISSION_MANAGE_ROLE_PERMISSION = 'manage role_permissions';

    private array $domainEvents = [];

    public function __construct(
        private ?string $id,
        private PermissionName $name,
        private GuardName $guardName,
        private AuthContext $context,
        private ?\DateTimeInterface $createdAt = null,
        private ?\DateTimeInterface $updatedAt = null
    ) {
    }

    public static function create(
        string $id,
        PermissionName $name,
        GuardName $guardName,
        ?AuthContext $context = null
    ): self {
        $permission = new self(
            $id,
            $name,
            $guardName,
            $context ?? AuthContext::default()
        );

        $permission->recordEvent(new PermissionCreated(
            $id,
            $name->getValue(),
            $guardName->getValue()
        ));

        return $permission;
    }

    public static function reconstitute(
        string $id,
        PermissionName $name,
        GuardName $guardName,
        AuthContext $context,
        ?\DateTimeInterface $createdAt = null,
        ?\DateTimeInterface $updatedAt = null
    ): self {
        return new self(
            $id,
            $name,
            $guardName,
            $context,
            $createdAt,
            $updatedAt
        );
    }

    public function getId(): ?string
    {
        return $this->id;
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

    public function getContext(): AuthContext
    {
        return $this->context;
    }

    public function setContext(AuthContext $context): void
    {
        $this->context = $context;
    }

    public function delete(): void
    {
        $this->recordEvent(new PermissionDeleted(
            $this->id,
            $this->name->getValue()
        ));
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function releaseEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    /**
     * Core RBAC permissions. Additional permissions are provided via config & PermissionRegistryInterface.
     *
     * @return array<int, string>
     */
    public static function getAllPermissions(): array
    {
        return [
            self::PERMISSION_SUPER_ADMIN,
            self::PERMISSION_MANAGE_ROLE_PERMISSION,
        ];
    }
}
