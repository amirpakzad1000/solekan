<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Entities;

use Studiobarg\RolePermission\Domain\Aggregates\AggregateRoot;
use Studiobarg\RolePermission\Domain\Events\PermissionAssignedToRole;
use Studiobarg\RolePermission\Domain\Events\RoleCreated;
use Studiobarg\RolePermission\Domain\Events\RoleDeleted;
use Studiobarg\RolePermission\Domain\Events\RoleUpdated;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;

/**
 * Role Aggregate Root
 *
 * Pure PHP Domain entity representing a core RBAC Role.
 */
final class Role extends AggregateRoot
{
    public const ROLE_SUPER_ADMIN = 'super admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_CONTENT_ADMIN = 'content admin';
    public const ROLE_AUTHOR = 'author';
    public const ROLE_SEO_MANAGER = 'seo manager';
    public const ROLE_USER = 'user';

    public function __construct(
        private ?string $id,
        private RoleName $name,
        private GuardName $guardName,
        private AuthContext $context,
        private array $permissions = [],
        private ?\DateTimeInterface $createdAt = null,
        private ?\DateTimeInterface $updatedAt = null
    ) {
    }

    public static function create(
        RoleName $name,
        GuardName $guardName,
        array $permissions = [],
        ?AuthContext $context = null,
        ?string $id = null
    ): self {
        $id = $id ?? self::generateUuidV4();

        $role = new self(
            $id,
            $name,
            $guardName,
            $context ?? AuthContext::default(),
            $permissions
        );

        $role->recordEvent(new RoleCreated(
            $id,
            $name->getValue(),
            $guardName->getValue(),
            $permissions
        ));

        return $role;
    }

    public static function reconstitute(
        string $id,
        RoleName $name,
        GuardName $guardName,
        AuthContext $context,
        array $permissions = [],
        ?\DateTimeInterface $createdAt = null,
        ?\DateTimeInterface $updatedAt = null
    ): self {
        return new self(
            $id,
            $name,
            $guardName,
            $context,
            $permissions,
            $createdAt,
            $updatedAt
        );
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getName(): RoleName
    {
        return $this->name;
    }

    public function getNameValue(): string
    {
        return $this->name->getValue();
    }

    public function isSuperAdmin(): bool
    {
        return $this->name->isSuperAdmin();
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

    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function syncPermissions(array $permissionNames): void
    {
        $oldPermissions = $this->permissions;
        $this->permissions = array_values(array_unique($permissionNames));

        if ($oldPermissions !== $this->permissions) {
            $this->recordEvent(new PermissionAssignedToRole(
                (string) $this->id,
                $this->name->getValue(),
                $oldPermissions,
                $this->permissions
            ));
        }
    }

    public function updateName(RoleName $newName): void
    {
        $oldName = $this->name->getValue();
        $this->name = $newName;

        $this->recordEvent(new RoleUpdated(
            (string) $this->id,
            $this->name->getValue(),
            ['name' => ['old' => $oldName, 'new' => $newName->getValue()]]
        ));
    }

    public function delete(): void
    {
        $this->recordEvent(new RoleDeleted(
            (string) $this->id,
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

    /**
     * Core RBAC default role definitions.
     *
     * @return array<string, array<int, string>>
     */
    public static function getRoleDefinitions(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => [
                Permission::PERMISSION_SUPER_ADMIN,
                Permission::PERMISSION_MANAGE_ROLE_PERMISSION,
            ],
            self::ROLE_ADMIN => [
                Permission::PERMISSION_MANAGE_ROLE_PERMISSION,
                'manage users',
                'view users',
                'manage settings',
                'manage notifications',
                'manage forms',
                'manage content',
                'manage articles',
                'manage own post',
                'manage categories',
                'manage tags',
                'manage pages',
                'manage comments',
                'manage portfolios',
                'services',
                'manage services',
                'view services',
                'create services',
                'update services',
                'delete services',
                'manage media',
                'manage seo',
                'manage-seo-monitor',
                'view analytics',
            ],
            self::ROLE_CONTENT_ADMIN => [
                'manage content',
                'manage articles',
                'manage own post',
                'manage categories',
                'manage tags',
                'manage pages',
                'manage comments',
                'manage portfolios',
                'services',
                'manage services',
                'view services',
                'create services',
                'update services',
                'delete services',
                'manage media',
            ],
            self::ROLE_AUTHOR => [
                'manage own post',
            ],
            self::ROLE_SEO_MANAGER => [
                'manage seo',
                'manage-seo-monitor',
                'view analytics',
            ],
            self::ROLE_USER => [],
        ];
    }

    private static function generateUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
