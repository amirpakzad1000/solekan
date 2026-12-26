<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Handlers\CommandHandlers;

use DateTimeImmutable;
use Studiobarg\User\Application\Commands\LoginUserCommand;
use Studiobarg\User\Application\Contracts\AuthManagerInterface;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\DTOs\AuthResultDTO;
use Studiobarg\User\Application\DTOs\UserIdentityDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\Events\LoginAttempted;
use Studiobarg\User\Domain\Events\LoginFailed;
use Studiobarg\User\Domain\Exceptions\AccountLockedException;
use Studiobarg\User\Domain\Exceptions\InvalidCredentialsException;
use Studiobarg\User\Domain\Services\RateLimiterInterface;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;

/**
 * LoginUserHandler (CQRS Authentication Chokepoint)
 * 
 * Strict Enterprise Security:
 * - Synchronous rate limiting BEFORE password verification.
 * - Synchronous security event dispatching (LoginFailed) on credential failure.
 * - Prevents login for inactive/banned accounts.
 * - Decoupled auth manager session orchestration.
 */
final class LoginUserHandler
{
    public const MAX_LOGIN_ATTEMPTS = 5;
    public const DECAY_SECONDS = 300; // 5 minutes

    public function __construct(
        private readonly UserRepositoryInterface $repository,
        private readonly AuthManagerInterface $authManager,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function handle(LoginUserCommand $command, ?string $ipAddress = null): AuthResultDTO
    {
        $ip = $ipAddress ?? '127.0.0.1';
        $identifier = trim($command->identifier);
        $rateLimitKey = 'login:' . md5(strtolower($identifier) . ':' . $ip);

        // 1. Synchronous Rate Limiting check BEFORE doing password verification
        $this->rateLimiter->attempt($rateLimitKey, self::MAX_LOGIN_ATTEMPTS, self::DECAY_SECONDS);

        // 2. Resolve Domain User by identifier (email, mobile, or username)
        $user = $this->findUserByIdentifier($identifier);

        if (!$user) {
            $this->eventDispatcher->dispatch(LoginFailed::create($identifier, $ip));
            throw new InvalidCredentialsException('اطلاعات ورود نامعتبر است.');
        }

        // 3. Check Account Security Lifecycle (Banned / Inactive)
        if ($user->isBanned()) {
            throw new AccountLockedException('حساب کاربری شما مسدود شده است. لطفاً با پشتیبانی تماس بگیرید.');
        }

        if ($user->isInactive()) {
            throw new AccountLockedException('حساب کاربری شما غیرفعال است.');
        }

        // 4. Verify Password Cryptographically
        if (!$user->password() || !$user->password()->verify($command->password)) {
            $this->eventDispatcher->dispatch(LoginFailed::create($identifier, $ip));
            throw new InvalidCredentialsException('اطلاعات ورود نامعتبر است.');
        }

        // 5. Successful Verification: Clear Rate Limiting
        $this->rateLimiter->clear($rateLimitKey);

        // 6. Establish Session via Auth Manager
        $this->authManager->loginById($user->id()->value(), $command->guard, $command->remember);

        // 7. Dispatch Audit Event
        $this->eventDispatcher->dispatch(new LoginAttempted(
            userId: $user->id(),
            identifier: $identifier,
            successful: true,
            ipAddress: $ip,
            occurredAt: new DateTimeImmutable()
        ));

        return AuthResultDTO::success(UserIdentityDTO::fromDomain($user), 'ورود با موفقیت انجام شد.');
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        // Try resolving by email
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            try {
                return $this->repository->findByEmail(Email::fromString($identifier));
            } catch (\Throwable) {
                return null;
            }
        }

        // Try resolving by mobile (Iranian 11-digit or normalized)
        if (preg_match('/^(?:\+98|0098|98|0)?9\d{9}$/', $identifier)) {
            try {
                return $this->repository->findByMobile(Mobile::fromString($identifier));
            } catch (\Throwable) {
                return null;
            }
        }

        // Try resolving by username
        try {
            return $this->repository->findByUsername(Username::fromString($identifier));
        } catch (\Throwable) {
            return null;
        }
    }
}

