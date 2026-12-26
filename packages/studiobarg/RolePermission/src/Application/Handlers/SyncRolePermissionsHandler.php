<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Studiobarg\RolePermission\Application\Commands\SyncRolePermissionsCommand;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Events\RolePermissionsSynced;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNotFoundException;
use Studiobarg\RolePermission\Domain\Exceptions\UnauthorizedException;

/**
 * Sync Role Permissions Handler
 */
final class SyncRolePermissionsHandler
{
    private readonly ?EventDispatcher $dispatcher;

    /** @var array<int, string> */
    private readonly array $protectedRoles;

    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
        ?EventDispatcher $dispatcher = null,
        ?array $protectedRoles = null
    ) {
        $this->dispatcher = $dispatcher ?? (function_exists('app') && app()->bound('events') ? app('events') : null);
        $configured = $protectedRoles ?? (
            function_exists('app') && app()->bound('config')
                ? (array) config('role-permission.protected_roles', ['super admin'])
                : ['super admin']
        );
        $this->protectedRoles = array_map(static fn ($r) => strtolower(trim((string) $r)), $configured);
    }

    public function handle(SyncRolePermissionsCommand $command): void
    {
        $role = $this->roleRepository->findById($command->roleId);

        if (!$role) {
            throw RoleNotFoundException::byId($command->roleId);
        }

        $isProtected = $role->getName()->isSuperAdmin()
            || in_array(strtolower(trim($role->getNameValue())), $this->protectedRoles, true);

        if ($isProtected && !$command->isSystemBypass) {
            throw UnauthorizedException::forProtectedRole('sync permissions on', $role->getNameValue());
        }

        $role->syncPermissions($command->permissionNames);

        $this->roleRepository->syncPermissions(
            $command->roleId,
            $command->permissionNames
        );

        $syncedEvent = new RolePermissionsSynced(
            roleId: (string) $role->getId(),
            roleName: $role->getNameValue(),
            permissionNames: $command->permissionNames,
            context: $role->getContext()
        );

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch($syncedEvent);
            foreach ($role->releaseEvents() as $event) {
                $this->dispatcher->dispatch($event);
            }
        }
    }
}
