<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Spatie\Permission\PermissionRegistrar;
use Studiobarg\RolePermission\Domain\Contracts\RolePermissionCacheRepositoryInterface;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Role Permission Cache Repository
 * 
 * Concrete implementation of RolePermissionCacheRepositoryInterface using
 * the typed Illuminate Cache Repository contract (no static facade).
 * 
 * Ensures surgical, deterministic cache invalidation with immediate consistency.
 */
final class RolePermissionCacheRepository implements RolePermissionCacheRepositoryInterface
{
    private const ROLES_PREFIX = 'roles';
    private const PERMISSIONS_PREFIX = 'permissions';
    private const LEGACY_PERMISSIONS_KEY = 'role_permission:permissions';
    private const DEFAULT_TTL = 3600; // 1 hour

    public function __construct(
        private readonly CacheRepository $cache
    ) {}

    public function getRoles(AuthContext $context): ?array
    {
        $key = $this->generateKey(self::ROLES_PREFIX, $context, 'all');
        $value = $this->cache->get($key);
        return is_array($value) ? $value : null;
    }

    public function putRoles(AuthContext $context, array $roles, ?int $ttl = null): bool
    {
        $key = $this->generateKey(self::ROLES_PREFIX, $context, 'all');
        return (bool) $this->cache->put($key, $roles, $ttl ?? self::DEFAULT_TTL);
    }

    public function getRole(AuthContext $context, string $roleName): mixed
    {
        $key = $this->generateKey(self::ROLES_PREFIX, $context, "name:{$roleName}");
        return $this->cache->get($key);
    }

    public function putRole(AuthContext $context, string $roleName, mixed $role, ?int $ttl = null): bool
    {
        $key = $this->generateKey(self::ROLES_PREFIX, $context, "name:{$roleName}");
        return (bool) $this->cache->put($key, $role, $ttl ?? self::DEFAULT_TTL);
    }

    public function forgetRole(AuthContext $context, string $roleName): bool
    {
        $key = $this->generateKey(self::ROLES_PREFIX, $context, "name:{$roleName}");
        return (bool) $this->cache->forget($key);
    }

    public function forgetRoles(AuthContext $context): bool
    {
        $allKey = $this->generateKey(self::ROLES_PREFIX, $context, 'all');
        return (bool) $this->cache->forget($allKey);
    }

    public function getPermissions(?AuthContext $context = null): ?array
    {
        $key = $context !== null
            ? $this->generateKey(self::PERMISSIONS_PREFIX, $context, 'all')
            : self::LEGACY_PERMISSIONS_KEY;

        $value = $this->cache->get($key);
        return is_array($value) ? $value : null;
    }

    public function putPermissions(array $permissions, ?AuthContext $context = null, ?int $ttl = null): bool
    {
        $key = $context !== null
            ? $this->generateKey(self::PERMISSIONS_PREFIX, $context, 'all')
            : self::LEGACY_PERMISSIONS_KEY;

        return (bool) $this->cache->put($key, $permissions, $ttl ?? self::DEFAULT_TTL);
    }

    public function getPermission(string $permissionName, ?AuthContext $context = null): mixed
    {
        $key = $context !== null
            ? $this->generateKey(self::PERMISSIONS_PREFIX, $context, "name:{$permissionName}")
            : self::PERMISSIONS_PREFIX . ":name:{$permissionName}";

        return $this->cache->get($key);
    }

    public function putPermission(string $permissionName, mixed $permission, ?AuthContext $context = null, ?int $ttl = null): bool
    {
        $key = $context !== null
            ? $this->generateKey(self::PERMISSIONS_PREFIX, $context, "name:{$permissionName}")
            : self::PERMISSIONS_PREFIX . ":name:{$permissionName}";

        return (bool) $this->cache->put($key, $permission, $ttl ?? self::DEFAULT_TTL);
    }

    public function forgetPermission(string $permissionName, ?AuthContext $context = null): bool
    {
        $key = $context !== null
            ? $this->generateKey(self::PERMISSIONS_PREFIX, $context, "name:{$permissionName}")
            : self::PERMISSIONS_PREFIX . ":name:{$permissionName}";

        return (bool) $this->cache->forget($key);
    }

    public function forgetPermissions(?AuthContext $context = null): bool
    {
        $key = $context !== null
            ? $this->generateKey(self::PERMISSIONS_PREFIX, $context, 'all')
            : self::LEGACY_PERMISSIONS_KEY;

        $cleared = (bool) $this->cache->forget($key);
        $this->cache->forget(self::LEGACY_PERMISSIONS_KEY);

        return $cleared;
    }

    /**
     * Surgical invalidation: instantly and synchronously invalidates ONLY the affected role
     * and its associated permission caches, guaranteeing immediate consistency.
     */
    public function invalidateRole(string $roleId, string $roleName, ?AuthContext $context = null): void
    {
        $guard = $context?->getGuardName() ?? (string) config('role-permission.guard_name', 'web');
        $contextsToClear = [
            AuthContext::create(AuthContext::TYPE_MAIN, $guard),
            AuthContext::create(AuthContext::TYPE_ADMIN, $guard),
        ];

        foreach ($contextsToClear as $ctx) {
            // Invalidate specific role cached items
            $this->cache->forget($this->generateKey(self::ROLES_PREFIX, $ctx, "name:{$roleName}"));
            $this->cache->forget($this->generateKey(self::ROLES_PREFIX, $ctx, "id:{$roleId}"));
            $this->cache->forget($this->generateKey(self::ROLES_PREFIX, $ctx, "permissions:{$roleId}"));
            // Invalidate the aggregate roles list for this context
            $this->cache->forget($this->generateKey(self::ROLES_PREFIX, $ctx, 'all'));
        }

        // Clear general role keys
        $this->cache->forget(self::ROLES_PREFIX . ":id:{$roleId}");
        $this->cache->forget(self::ROLES_PREFIX . ":name:{$roleName}");

        // Invalidate Spatie's in-memory / cache permission registrar synchronously if loaded
        if (function_exists('app') && app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function forgetRoleByIdAndName(string $roleId, string $roleName, ?AuthContext $context = null): void
    {
        $this->invalidateRole($roleId, $roleName, $context);
    }

    public function forgetRolesList(?AuthContext $context = null): void
    {
        if ($context !== null) {
            $this->forgetRoles($context);
        } else {
            $this->forgetRoles(AuthContext::default());
        }
    }

    public function clearAll(): bool
    {
        // Surgical purge of role and permission keys
        $this->cache->forget(self::LEGACY_PERMISSIONS_KEY);
        $this->forgetRoles(AuthContext::default());
        $this->forgetPermissions();

        if (function_exists('app') && app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return true;
    }

    public function remember(string $key, ?int $ttl, callable $callback): mixed
    {
        return $this->cache->remember($key, $ttl ?? self::DEFAULT_TTL, $callback);
    }

    private function generateKey(string $prefix, AuthContext $context, ?string $suffix = null): string
    {
        $parts = [$prefix, $context->getKey()];

        if ($suffix !== null) {
            $parts[] = $suffix;
        }

        return implode(':', $parts);
    }
}

