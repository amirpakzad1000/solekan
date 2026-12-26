<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Studiobarg\RolePermission\Application\Commands\DeleteRoleCommand;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Exceptions\CannotDeleteRoleWithUsersException;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNotFoundException;
use Studiobarg\RolePermission\Domain\Exceptions\UnauthorizedException;

/**
 * Delete Role Handler
 *
 * Enforces self-protection guards: prevents deleting Super Admin or configured
 * protected system roles, or roles currently assigned to users.
 */
final class DeleteRoleHandler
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

    public function handle(DeleteRoleCommand $command): void
    {
        $role = $this->roleRepository->findById($command->roleId);

        if (!$role) {
            throw RoleNotFoundException::byId($command->roleId);
        }

        $isProtected = $role->getName()->isSuperAdmin()
            || in_array(strtolower(trim($role->getNameValue())), $this->protectedRoles, true);

        if ($isProtected && !$command->isSystemBypass) {
            throw UnauthorizedException::forProtectedRole('delete', $role->getNameValue());
        }

        if ($this->roleRepository->hasUsers($command->roleId)) {
            throw new CannotDeleteRoleWithUsersException(
                $role->getNameValue(),
                1
            );
        }

        $role->delete();

        if ($this->dispatcher !== null) {
            foreach ($role->releaseEvents() as $event) {
                $this->dispatcher->dispatch($event);
            }
        }

        $this->roleRepository->delete($command->roleId);
    }
}
