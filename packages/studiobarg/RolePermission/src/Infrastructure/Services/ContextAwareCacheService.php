<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Services;

use Studiobarg\RolePermission\Domain\Contracts\RolePermissionCacheRepositoryInterface;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Context-Aware Cache Service
 * 
 * Provides context-isolated caching for roles and permissions.
 * Relies strictly on the typed RolePermissionCacheRepositoryInterface (no static Cache facade).
 * Ensures cache keys are unique per context to prevent cross-context data leakage.
 */
final class ContextAwareCacheService
{
    public function __construct(
        private readonly RolePermissionCacheRepositoryInterface $cacheRepository
    ) {}

    /**
     * Get all roles for a specific context from cache
     * 
     * @param AuthContext $context
     * @return array<mixed>|null
     */
    public function getRoles(AuthContext $context): ?array
    {
        return $this->cacheRepository->getRoles($context);
    }

    /**
     * Store roles for a specific context in cache
     * 
     * @param AuthContext $context
     * @param array<mixed> $roles
     * @param int|null $ttl Time to live in seconds (null = default)
     */
    public function putRoles(AuthContext $context, array $roles, ?int $ttl = null): bool
    {
        return $this->cacheRepository->putRoles($context, $roles, $ttl);
    }

    /**
     * Get a specific role by name for a context from cache
     */
    public function getRole(AuthContext $context, string $roleName): mixed
    {
        return $this->cacheRepository->getRole($context, $roleName);
    }

    /**
     * Store a specific role by name for a context in cache
     */
    public function putRole(AuthContext $context, string $roleName, mixed $role, ?int $ttl = null): bool
    {
        return $this->cacheRepository->putRole($context, $roleName, $role, $ttl);
    }

    /**
     * Get all permissions for a specific context from cache
     * 
     * @return array<mixed>|null
     */
    public function getPermissions(AuthContext $context): ?array
    {
        return $this->cacheRepository->getPermissions($context);
    }

    /**
     * Store permissions for a specific context in cache
     * 
     * @param array<mixed> $permissions
     */
    public function putPermissions(AuthContext $context, array $permissions, ?int $ttl = null): bool
    {
        return $this->cacheRepository->putPermissions($permissions, $context, $ttl);
    }

    /**
     * Get a specific permission by name for a context from cache
     */
    public function getPermission(AuthContext $context, string $permissionName): mixed
    {
        return $this->cacheRepository->getPermission($permissionName, $context);
    }

    /**
     * Store a specific permission by name for a context in cache
     */
    public function putPermission(AuthContext $context, string $permissionName, mixed $permission, ?int $ttl = null): bool
    {
        return $this->cacheRepository->putPermission($permissionName, $permission, $context, $ttl);
    }

    /**
     * Invalidate all roles cache for a specific context
     */
    public function forgetRoles(AuthContext $context): bool
    {
        return $this->cacheRepository->forgetRoles($context);
    }

    /**
     * Invalidate all permissions cache for a specific context
     */
    public function forgetPermissions(AuthContext $context): bool
    {
        return $this->cacheRepository->forgetPermissions($context);
    }

    /**
     * Invalidate a specific role cache
     */
    public function forgetRole(AuthContext $context, string $roleName): bool
    {
        return $this->cacheRepository->forgetRole($context, $roleName);
    }

    /**
     * Invalidate a specific permission cache
     */
    public function forgetPermission(AuthContext $context, string $permissionName): bool
    {
        return $this->cacheRepository->forgetPermission($permissionName, $context);
    }

    /**
     * Invalidate a role surgically across caches.
     */
    public function invalidateRole(string $roleId, string $roleName, ?AuthContext $context = null): void
    {
        $this->cacheRepository->invalidateRole($roleId, $roleName, $context);
    }

    /**
     * Clear all context-aware caches
     */
    public function clearAll(): bool
    {
        return $this->cacheRepository->clearAll();
    }

    /**
     * Remember callback result with context-aware caching
     */
    public function remember(AuthContext $context, string $key, callable $callback, ?int $ttl = null): mixed
    {
        $cacheKey = "custom:{$context->getKey()}:{$key}";
        return $this->cacheRepository->remember($cacheKey, $ttl, $callback);
    }
}
