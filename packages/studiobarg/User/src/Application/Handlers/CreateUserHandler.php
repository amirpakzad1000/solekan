<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Handlers;

use DateTimeImmutable;
use Studiobarg\User\Domain\ValueObjects\RoleName;
use Studiobarg\User\Application\Commands\CreateUserCommand;
use Studiobarg\User\Application\Contracts\IdGeneratorInterface;
use Studiobarg\User\Application\DTOs\UserResponseDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\Enums\UserStatus;
use Studiobarg\User\Domain\Exceptions\UserAlreadyExistsException;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;

/**
 * CreateUserHandler (CQRS Admin User Creation)
 * 
 * Secure Command Handler for administrative user creation.
 * Integrates directly with RolePermission module Value Objects.
 */
final class CreateUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $repository,
        private readonly IdGeneratorInterface $idGenerator
    ) {
    }

    public function handle(CreateUserCommand $command): UserResponseDTO
    {
        $email = Email::fromString($command->email);
        
        if ($this->repository->findByEmail($email)) {
            throw UserAlreadyExistsException::withEmail($command->email);
        }

        $user = new User(
            id: UserId::fromString($this->idGenerator->generate()),
            name: $command->name,
            email: $email,
            status: UserStatus::ACTIVE,
            mobile: $command->mobile ? Mobile::fromString($command->mobile) : null,
            password: Password::fromRaw($command->password),
            username: $command->username ? Username::fromString($command->username) : null,
            createdAt: new DateTimeImmutable()
        );

        // Assign explicit roles or fallback to default 'user' role
        if (!empty($command->roles)) {
            foreach ($command->roles as $role) {
                $roleName = $role instanceof RoleName ? $role : RoleName::fromString((string) $role);
                $user->assignRole($roleName);
            }
        } else {
            $user->assignRole(RoleName::fromString('user'));
        }

        $this->repository->save($user);

        return UserResponseDTO::fromDomain($user);
    }
}
