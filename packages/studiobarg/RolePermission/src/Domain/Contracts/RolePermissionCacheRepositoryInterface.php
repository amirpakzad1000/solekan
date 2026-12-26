<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Contracts;

use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Role Permission Cache Repository Interface
 * 
 * Strictly typed caching boundary for roles and permissions.
 * Abstracts the underlying cache store away from application and domain services.
 */
interface RolePermissionCacheRepositoryInterface
{
    /**
     * Get all roles for a specific context.
     * 
     * @return array<mixed>|null
     */
    public function getRoles(AuthContext $context): ?array;

    /**
     * Store all roles for a specific context.
     * 
     * @param array<mixed> $roles
     */
    public function putRoles(AuthContext $context, array $roles, ?int $ttl = null): bool;

    /**
     * Get a specific role by name for a context.
     */
    public function getRole(AuthContext $context, string $roleName): mixed;

    /**
     * Store a specific role by name for a context.
     */
    public function putRole(AuthContext $context, string $roleName, mixed $role, ?int $ttl = null): bool;

    /**
     * Forget a specific role by name for a context.
     */
    public function forgetRole(AuthContext $context, string $roleName): bool;

    /**
     * Invalidate all roles cache for a specific context.
     */
    public function forgetRoles(AuthContext $context): bool;

    /**
     * Get all permissions (context-aware or global).
     * 
     * @return array<mixed>|null
     */
    public function getPermissions(?AuthContext $context = null): ?array;

    /**
     * Store permissions (context-aware or global).
     * 
     * @param array<mixed> $permissions
     */
    public function putPermissions(array $permissions, ?AuthContext $context = null, ?int $ttl = null): bool;

    /**
     * Get a specific permission by name.
     */
    public function getPermission(string $permissionName, ?AuthContext $context = null): mixed;

    /**
     * Store a specific permission by name.
     */
    public function putPermission(string $permissionName, mixed $permission, ?AuthContext $context = null, ?int $ttl = null): bool;

    /**
     * Forget a specific permission by name.
     */
    public function forgetPermission(string $permissionName, ?AuthContext $context = null): bool;

    /**
     * Invalidate all permissions cache (context-aware or global).
     */
    public function forgetPermissions(?AuthContext $context = null): bool;

    /**
     * Surgically invalidate all cache entries for a specific role.
     * Guaranteed immediate consistency with zero eventual consistency delay.
     * 
     * @param string $roleId
     * @param string $roleName
     * @param AuthContext|null $context
     */
    public function invalidateRole(string $roleId, string $roleName, ?AuthContext $context = null): void;

    /**
     * Invalidate role by id and name across contexts.
     */
    public function forgetRoleByIdAndName(string $roleId, string $roleName, ?AuthContext $context = null): void;

    /**
     * Invalidate cached role lists.
     */
    public function forgetRolesList(?AuthContext $context = null): void;

    /**
     * Clear all role/permission caches.
     */
    public function clearAll(): bool;

    /**
     * Remember item in cache.
     */
    public function remember(string $key, ?int $ttl, callable $callback): mixed;
}

