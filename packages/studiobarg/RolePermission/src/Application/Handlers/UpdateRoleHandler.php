<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Studiobarg\RolePermission\Application\Commands\UpdateRoleCommand;
use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Events\RolePermissionsSynced;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNameAlreadyExistsException;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNotFoundException;
use Studiobarg\RolePermission\Domain\Exceptions\UnauthorizedException;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Update Role Handler
 *
 * Enforces self-protection & privilege escalation guards and dispatches synchronous
 * RolePermissionsSynced event for immediate cache consistency.
 */
final class UpdateRoleHandler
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

    public function handle(UpdateRoleCommand $command): RoleDTO
    {
        $dto = $command->dto;

        $role = $this->roleRepository->findById($dto->id);

        if (!$role) {
            throw RoleNotFoundException::byId($dto->id);
        }

        $currentIsProtected = $role->getName()->isSuperAdmin()
            || in_array(strtolower(trim($role->getNameValue())), $this->protectedRoles, true);
        $targetIsProtected = $dto->name->isSuperAdmin()
            || in_array(strtolower(trim($dto->name->getValue())), $this->protectedRoles, true);

        if (($currentIsProtected || $targetIsProtected) && !$command->isSystemBypass) {
            throw UnauthorizedException::forProtectedRole('update', $role->getNameValue());
        }

        $context = $dto->context
            ?? $role->getContext()
            ?? AuthContext::fromGuard($dto->guardName->getValue());

        if ($dto->context !== null) {
            $role->setContext($dto->context);
        }

        if ($this->roleRepository->nameExistsForContext($dto->name, $context, $dto->id)) {
            throw new RoleNameAlreadyExistsException(
                $dto->name->getValue(),
                $dto->guardName->getValue()
            );
        }

        if (!$role->getName()->equals($dto->name)) {
            $role->updateName($dto->name);
        }

        $role->syncPermissions($dto->permissions);

        $savedRole = $this->roleRepository->save($role);

        $this->roleRepository->syncPermissions(
            (string) $savedRole->getId(),
            $dto->permissions
        );

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch(new RolePermissionsSynced(
                roleId: (string) $savedRole->getId(),
                roleName: $savedRole->getNameValue(),
                permissionNames: $dto->permissions,
                context: $savedRole->getContext()
            ));

            foreach ($savedRole->releaseEvents() as $event) {
                $this->dispatcher->dispatch($event);
            }
        }

        $savedRole = $this->roleRepository->findById((string) $savedRole->getId()) ?? $savedRole;

        return RoleDTO::fromEntity($savedRole);
    }
}
