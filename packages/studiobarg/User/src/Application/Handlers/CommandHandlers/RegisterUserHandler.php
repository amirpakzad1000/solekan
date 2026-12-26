<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Handlers\CommandHandlers;

use DateTimeImmutable;
use Studiobarg\User\Domain\ValueObjects\RoleName;
use Studiobarg\User\Application\Commands\RegisterUserCommand;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Application\Contracts\IdGeneratorInterface;
use Studiobarg\User\Application\Contracts\TransactionManagerInterface;
use Studiobarg\User\Application\DTOs\UserIdentityDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Entities\User as DomainUser;
use Studiobarg\User\Domain\Enums\UserStatus;
use Studiobarg\User\Domain\Events\UserRegistered;
use Studiobarg\User\Domain\Exceptions\UserAlreadyExistsException;
use Studiobarg\User\Domain\Services\PasswordHasherInterface;
use Studiobarg\User\Domain\Services\RateLimiterInterface;
use Studiobarg\User\Domain\Services\UserUniquenessChecker;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;

/**
 * RegisterUserHandler
 * 
 * Secure CQRS Command Handler for user self-registration.
 * - Synchronous rate-limiting chokepoint before any hashing or DB queries.
 * - Automatic default role assignment ('user') via RolePermission module.
 * - Atomic transactional persistence.
 * - Asynchronous notification triggering (UserRegistered).
 */
final class RegisterUserHandler
{
    private const MAX_REGISTRATION_ATTEMPTS = 5;
    private const DECAY_SECONDS = 300; // 5 minutes

    public function __construct(
        private readonly UserRepositoryInterface $repository,
        private readonly PasswordHasherInterface $passwordHasher,
        private readonly UserUniquenessChecker $uniquenessChecker,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly FrameworkAuthEventDispatcherInterface $frameworkEventDispatcher,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly TransactionManagerInterface $transactionManager
    ) {
    }

    public function handle(RegisterUserCommand $command): UserIdentityDTO
    {
        // 1. Synchronous Rate Limiting BEFORE any hashing or DB queries
        $rateLimitKey = 'register:' . md5(($command->ipAddress ?? 'unknown') . ':' . strtolower($command->email));
        $this->rateLimiter->attempt($rateLimitKey, self::MAX_REGISTRATION_ATTEMPTS, self::DECAY_SECONDS);

        // 2. Fortify domain boundary with Value Objects & uniqueness checks
        $email = Email::fromString($command->email);
        
        if (!$this->uniquenessChecker->isEmailUnique($email)) {
            throw UserAlreadyExistsException::withEmail($command->email);
        }

        $mobile = null;
        if ($command->mobile) {
            $mobile = Mobile::fromString($command->mobile);
            if (!$this->uniquenessChecker->isMobileUnique($mobile)) {
                throw UserAlreadyExistsException::withMobile($command->mobile);
            }
        }

        $username = null;
        if ($command->username) {
            $username = Username::fromString($command->username);
            if (!$this->uniquenessChecker->isUsernameUnique($username)) {
                throw UserAlreadyExistsException::withUsername($command->username);
            }
        }

        $passwordVo = Password::fromRaw($command->password);
        
        // 3. Domain Entity instantiation
        $domainUser = new DomainUser(
            id: UserId::fromString($this->idGenerator->generate()),
            name: $command->name,
            email: $email,
            status: UserStatus::ACTIVE,
            mobile: $mobile,
            password: $passwordVo,
            username: $username,
            createdAt: new DateTimeImmutable()
        );

        // 4. Default Role Assignment using RolePermission module
        $domainUser->assignRole(RoleName::fromString('user'));

        // 5. Transactional Persistence
        $this->transactionManager->transaction(function () use ($domainUser) {
            $this->repository->save($domainUser);
        });

        // 6. Asynchronous Notification dispatch
        $this->eventDispatcher->dispatch(UserRegistered::create($domainUser->id()));
        $this->frameworkEventDispatcher->dispatchRegistered($domainUser->id()->value());

        return UserIdentityDTO::fromDomain($domainUser);
    }
}
