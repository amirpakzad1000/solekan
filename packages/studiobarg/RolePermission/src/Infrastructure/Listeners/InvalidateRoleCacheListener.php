<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Listeners;

use Studiobarg\RolePermission\Domain\Contracts\RolePermissionCacheRepositoryInterface;
use Studiobarg\RolePermission\Domain\Events\RoleCreated;
use Studiobarg\RolePermission\Domain\Events\RoleDeleted;
use Studiobarg\RolePermission\Domain\Events\RolePermissionsSynced;
use Studiobarg\RolePermission\Domain\Events\RoleUpdated;

/**
 * Invalidate Role Cache Listener
 * 
 * Synchronous event listener that guarantees Immediate Consistency for ACL.
 * CRITICAL SECURITY RULE: This listener is NEVER queued. Permission revocation and
 * role updates must invalidate cache immediately within the active request.
 */
final class InvalidateRoleCacheListener
{
    public function __construct(
        private readonly RolePermissionCacheRepositoryInterface $cacheRepository
    ) {}

    public function handle(object $event): void
    {
        if ($event instanceof RolePermissionsSynced) {
            // Surgical invalidation specifically for this role
            $this->cacheRepository->invalidateRole(
                $event->roleId,
                $event->roleName,
                $event->context
            );
            return;
        }

        if ($event instanceof RoleUpdated) {
            $this->cacheRepository->forgetRoleByIdAndName($event->roleId, $event->roleName);
            return;
        }

        if ($event instanceof RoleDeleted) {
            $this->cacheRepository->forgetRoleByIdAndName($event->roleId, $event->roleName);
            return;
        }

        if ($event instanceof RoleCreated) {
            $this->cacheRepository->forgetRolesList();
            return;
        }
    }
}

