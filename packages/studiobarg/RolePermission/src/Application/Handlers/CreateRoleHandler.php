<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Handlers;

use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Studiobarg\RolePermission\Application\Commands\CreateRoleCommand;
use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\Exceptions\RoleNameAlreadyExistsException;
use Studiobarg\RolePermission\Domain\Exceptions\UnauthorizedException;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Create Role Handler
 * 
 * Handles the CreateRoleCommand.
 * Enforces Zero Privilege Escalation: Prevents unauthorized creation of "Super Admin" role.
 */
final class CreateRoleHandler
{
    private readonly ?EventDispatcher $dispatcher;

    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
        ?EventDispatcher $dispatcher = null
    ) {
        $this->dispatcher = $dispatcher ?? (function_exists('app') && app()->bound('events') ? app('events') : null);
    }

    public function handle(CreateRoleCommand $command): RoleDTO
    {
        $dto = $command->dto;

        // Privilege Escalation Guard: Block creation of Super Admin role unless explicitly bypassed
        if ($dto->name->isSuperAdmin() && !$command->isSystemBypass) {
            throw UnauthorizedException::forProtectedRole('create', $dto->name->getValue());
        }

        // Resolve context
        $context = $dto->context ?? AuthContext::fromGuard($dto->guardName->getValue());

        // Check if role name already exists within this context
        if ($this->roleRepository->nameExistsForContext($dto->name, $context)) {
            throw new RoleNameAlreadyExistsException(
                $dto->name->getValue(),
                $dto->guardName->getValue()
            );
        }

        // Create role domain entity
        $role = Role::create(
            name: $dto->name,
            guardName: $dto->guardName,
            permissions: $dto->permissions,
            context: $context
        );

        // Save role
        $savedRole = $this->roleRepository->save($role);

        // Sync permissions if provided
        if (!empty($dto->permissions)) {
            $this->roleRepository->syncPermissions(
                (string) $savedRole->getId(),
                $dto->permissions
            );
            
            // Reload role with updated permissions
            $savedRole = $this->roleRepository->findById((string) $savedRole->getId()) ?? $savedRole;
        }

        // Dispatch domain events
        if ($this->dispatcher !== null) {
            foreach ($savedRole->releaseEvents() as $event) {
                $this->dispatcher->dispatch($event);
            }
        }

        return RoleDTO::fromEntity($savedRole);
    }
}
