<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\User\Application\Commands\CreateUserCommand;
use Studiobarg\User\Application\Commands\LoginUserCommand;
use Studiobarg\User\Application\Commands\RegisterUserCommand;
use Studiobarg\User\Application\Contracts\AuthManagerInterface;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Application\Contracts\IdGeneratorInterface;
use Studiobarg\User\Application\Contracts\TransactionManagerInterface;
use Studiobarg\User\Application\Handlers\CommandHandlers\LoginUserHandler;
use Studiobarg\User\Application\Handlers\CommandHandlers\RegisterUserHandler;
use Studiobarg\User\Application\Handlers\CreateUserHandler;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\Enums\UserStatus as UserStatusEnum;
use Studiobarg\User\Domain\Events\LoginFailed;
use Studiobarg\User\Domain\Events\UserRegistered;
use Studiobarg\User\Domain\Exceptions\AccountLockedException;
use Studiobarg\User\Domain\Exceptions\InvalidCredentialsException;
use Studiobarg\User\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\User\Domain\Services\PasswordHasherInterface;
use Studiobarg\User\Domain\Services\RateLimiterInterface;
use Studiobarg\User\Domain\Services\UserUniquenessChecker;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;

final class CqrsHandlerSecurityTest extends TestCase
{
    public function test_register_user_handler_assigns_default_user_role(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $passwordHasher = $this->createMock(PasswordHasherInterface::class);
        $uniquenessChecker = new UserUniquenessChecker($repository);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $idGenerator = $this->createMock(IdGeneratorInterface::class);
        $frameworkDispatcher = $this->createMock(FrameworkAuthEventDispatcherInterface::class);
        $rateLimiter = $this->createMock(RateLimiterInterface::class);
        $transactionManager = $this->createMock(TransactionManagerInterface::class);

        $repository->method('findByEmail')->willReturn(null);
        $repository->method('findByMobile')->willReturn(null);
        $repository->method('findByUsername')->willReturn(null);
        $idGenerator->method('generate')->willReturn('550e8400-e29b-41d4-a716-446655440000');

        $rateLimiter->expects($this->once())
            ->method('attempt')
            ->willReturn(true);

        $transactionManager->expects($this->once())
            ->method('transaction')
            ->willReturnCallback(function (callable $callback) {
                return $callback();
            });

        // Verify user saved to repository has 'user' role automatically assigned
        $repository->expects($this->once())
            ->method('save')
            ->with($this->callback(function (User $user) {
                return $user->hasRole('user')
                    && !$user->isAdmin()
                    && !$user->isSuperAdmin();
            }));

        $eventDispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->isInstanceOf(UserRegistered::class));

        $handler = new RegisterUserHandler(
            $repository,
            $passwordHasher,
            $uniquenessChecker,
            $eventDispatcher,
            $idGenerator,
            $frameworkDispatcher,
            $rateLimiter,
            $transactionManager
        );

        $command = new RegisterUserCommand(
            name: 'Jane Doe',
            email: 'jane@example.com',
            password: 'SecurePassword123!',
            mobile: '09121234567',
            username: 'janedoe',
            ipAddress: '192.168.1.1'
        );

        $result = $handler->handle($command);

        $this->assertEquals('Jane Doe', $result->name);
        $this->assertEquals('jane@example.com', $result->email);
    }

    public function test_register_user_handler_rate_limits_before_operations(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $passwordHasher = $this->createMock(PasswordHasherInterface::class);
        $uniquenessChecker = new UserUniquenessChecker($repository);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $idGenerator = $this->createMock(IdGeneratorInterface::class);
        $frameworkDispatcher = $this->createMock(FrameworkAuthEventDispatcherInterface::class);
        $rateLimiter = $this->createMock(RateLimiterInterface::class);
        $transactionManager = $this->createMock(TransactionManagerInterface::class);

        // Rate limiter throws RateLimitExceededException
        $rateLimiter->expects($this->once())
            ->method('attempt')
            ->willThrowException(new RateLimitExceededException('Rate limit exceeded', 60));

        // Repository and transaction must NEVER be called
        $repository->expects($this->never())->method('findByEmail');
        $repository->expects($this->never())->method('save');
        $transactionManager->expects($this->never())->method('transaction');

        $handler = new RegisterUserHandler(
            $repository,
            $passwordHasher,
            $uniquenessChecker,
            $eventDispatcher,
            $idGenerator,
            $frameworkDispatcher,
            $rateLimiter,
            $transactionManager
        );

        $command = new RegisterUserCommand(
            name: 'Attacker',
            email: 'spam@evil.com',
            password: 'BadPassword1!',
            ipAddress: '10.0.0.1'
        );

        $this->expectException(RateLimitExceededException::class);
        $handler->handle($command);
    }

    public function test_create_user_handler_assigns_default_user_role(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $idGenerator = $this->createMock(IdGeneratorInterface::class);

        $repository->method('findByEmail')->willReturn(null);
        $idGenerator->method('generate')->willReturn('550e8400-e29b-41d4-a716-446655440001');

        $repository->expects($this->once())
            ->method('save')
            ->with($this->callback(function (User $user) {
                return $user->hasRole('user');
            }));

        $handler = new CreateUserHandler($repository, $idGenerator);

        $command = new CreateUserCommand(
            name: 'New User',
            email: 'newuser@example.com',
            password: 'Password123!',
            mobile: '09129998877'
        );

        $response = $handler->handle($command);
        $this->assertEquals('newuser@example.com', $response->email);
    }

    public function test_login_user_handler_rate_limits_before_password_check(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $authManager = $this->createMock(AuthManagerInterface::class);
        $rateLimiter = $this->createMock(RateLimiterInterface::class);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);

        $rateLimiter->expects($this->once())
            ->method('attempt')
            ->willThrowException(new RateLimitExceededException('Too many attempts', 300));

        // Repository and AuthManager should NEVER be called
        $repository->expects($this->never())->method('findByEmail');
        $authManager->expects($this->never())->method('loginById');

        $handler = new LoginUserHandler($repository, $authManager, $rateLimiter, $eventDispatcher);

        $command = new LoginUserCommand(
            identifier: 'victim@example.com',
            password: 'WrongPassword123!'
        );

        $this->expectException(RateLimitExceededException::class);
        $handler->handle($command, '1.2.3.4');
    }

    public function test_login_user_handler_handles_wrong_credentials_synchronously(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $authManager = $this->createMock(AuthManagerInterface::class);
        $rateLimiter = $this->createMock(RateLimiterInterface::class);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);

        $rateLimiter->method('attempt')->willReturn(true);

        // User exists with different password
        $user = new User(
            id: UserId::fromString('550e8400-e29b-41d4-a716-446655440002'),
            name: 'Existing User',
            email: Email::fromString('existing@example.com'),
            status: UserStatusEnum::ACTIVE,
            password: Password::fromRaw('CorrectPassword123!')
        );

        $repository->method('findByEmail')->willReturn($user);

        // LoginFailed event MUST be dispatched synchronously
        $eventDispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function ($event) {
                return $event instanceof LoginFailed
                    && $event->identifier === 'existing@example.com'
                    && $event->ipAddress === '5.6.7.8';
            }));

        $authManager->expects($this->never())->method('loginById');

        $handler = new LoginUserHandler($repository, $authManager, $rateLimiter, $eventDispatcher);

        $command = new LoginUserCommand(
            identifier: 'existing@example.com',
            password: 'BadPassword456!'
        );

        $this->expectException(InvalidCredentialsException::class);
        $handler->handle($command, '5.6.7.8');
    }

    public function test_login_user_handler_blocks_banned_user(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $authManager = $this->createMock(AuthManagerInterface::class);
        $rateLimiter = $this->createMock(RateLimiterInterface::class);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);

        $rateLimiter->method('attempt')->willReturn(true);

        $bannedUser = new User(
            id: UserId::fromString('550e8400-e29b-41d4-a716-446655440003'),
            name: 'Banned Person',
            email: Email::fromString('banned@example.com'),
            status: UserStatusEnum::BANNED,
            password: Password::fromRaw('CorrectPassword123!')
        );

        $repository->method('findByEmail')->willReturn($bannedUser);
        $authManager->expects($this->never())->method('loginById');

        $handler = new LoginUserHandler($repository, $authManager, $rateLimiter, $eventDispatcher);

        $command = new LoginUserCommand(
            identifier: 'banned@example.com',
            password: 'CorrectPassword123!'
        );

        $this->expectException(AccountLockedException::class);
        $handler->handle($command, '1.1.1.1');
    }
}
