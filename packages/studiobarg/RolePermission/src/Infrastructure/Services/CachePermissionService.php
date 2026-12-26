<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Services;

use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;
use Studiobarg\RolePermission\Domain\Contracts\RolePermissionCacheRepositoryInterface;

/**
 * Cache Permission Service
 * 
 * Infrastructure service for caching permissions.
 * Relies strictly on the typed RolePermissionCacheRepositoryInterface (no static Cache facade).
 */
final class CachePermissionService
{
    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository,
        private readonly RolePermissionCacheRepositoryInterface $cacheRepository
    ) {}

    /**
     * Get all permissions from cache or database
     * 
     * @return array<mixed>
     */
    public function getAllPermissions(): array
    {
        $cached = $this->cacheRepository->getPermissions();
        if ($cached !== null) {
            return $cached;
        }

        $permissions = $this->permissionRepository->all();
        $this->cacheRepository->putPermissions($permissions);

        return $permissions;
    }

    /**
     * Clear permissions cache
     */
    public function clearCache(): void
    {
        $this->cacheRepository->forgetPermissions();
    }

    /**
     * Refresh permissions cache
     * 
     * @return array<mixed>
     */
    public function refreshCache(): array
    {
        $this->clearCache();
        return $this->getAllPermissions();
    }
}
