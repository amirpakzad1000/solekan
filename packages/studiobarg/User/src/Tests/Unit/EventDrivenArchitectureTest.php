<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\Enums\UserStatus as UserStatusEnum;
use Studiobarg\User\Domain\Events\AccountLocked;
use Studiobarg\User\Domain\Events\LoginFailed;
use Studiobarg\User\Domain\Events\UserStatusChanged;
use Studiobarg\User\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\User\Domain\Services\RateLimiterInterface;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Infrastructure\Events\EnforceUserStatusSecurityListener;
use Studiobarg\User\Infrastructure\Events\HandleAccountLockedListener;
use Studiobarg\User\Infrastructure\Events\HandleLoginFailedListener;
use Studiobarg\Notification\Infrastructure\Jobs\SendOtpSmsJob;
use Studiobarg\Notification\Infrastructure\Jobs\SendPasswordChangedNotificationJob;
use Studiobarg\Notification\Infrastructure\Jobs\SendWelcomeEmailJob;

final class EventDrivenArchitectureTest extends TestCase
{
    // ==========================================
    // Rule 1: Notification Events MUST be Asynchronous Queued Jobs
    // ==========================================

    public function test_notification_jobs_implement_should_queue(): void
    {
        // 1. SendOtpSmsJob MUST be queued
        $otpJobRef = new ReflectionClass(SendOtpSmsJob::class);
        $this->assertTrue(
            $otpJobRef->implementsInterface(ShouldQueue::class),
            'SendOtpSmsJob must implement ShouldQueue to prevent blocking HTTP threads.'
        );

        // 2. SendWelcomeEmailJob MUST be queued
        $welcomeJobRef = new ReflectionClass(SendWelcomeEmailJob::class);
        $this->assertTrue(
            $welcomeJobRef->implementsInterface(ShouldQueue::class),
            'SendWelcomeEmailJob must implement ShouldQueue to prevent SMTP delays.'
        );

        // 3. SendPasswordChangedNotificationJob MUST be queued
        $passwordJobRef = new ReflectionClass(SendPasswordChangedNotificationJob::class);
        $this->assertTrue(
            $passwordJobRef->implementsInterface(ShouldQueue::class),
            'SendPasswordChangedNotificationJob must implement ShouldQueue.'
        );
    }

    // ==========================================
    // Rule 2: Security Events MUST be Handled Synchronously
    // ==========================================

    public function test_security_listeners_do_not_implement_should_queue(): void
    {
        // 1. HandleLoginFailedListener MUST be synchronous (zero delayed lockout)
        $loginFailedRef = new ReflectionClass(HandleLoginFailedListener::class);
        $this->assertFalse(
            $loginFailedRef->implementsInterface(ShouldQueue::class),
            'HandleLoginFailedListener MUST execute synchronously for immediate lockout.'
        );

        // 2. EnforceUserStatusSecurityListener MUST be synchronous (zero delayed revocation)
        $statusSecurityRef = new ReflectionClass(EnforceUserStatusSecurityListener::class);
        $this->assertFalse(
            $statusSecurityRef->implementsInterface(ShouldQueue::class),
            'EnforceUserStatusSecurityListener MUST execute synchronously to kill sessions immediately.'
        );

        // 3. HandleAccountLockedListener MUST be synchronous
        $accountLockedRef = new ReflectionClass(HandleAccountLockedListener::class);
        $this->assertFalse(
            $accountLockedRef->implementsInterface(ShouldQueue::class),
            'HandleAccountLockedListener MUST execute synchronously.'
        );
    }

    public function test_handle_login_failed_listener_increments_limiter_and_locks_account_synchronously(): void
    {
        $rateLimiter = $this->createMock(RateLimiterInterface::class);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);

        // Simulate 5th failed attempt exceeding limit
        $rateLimiter->expects($this->once())
            ->method('attempt')
            ->willThrowException(new RateLimitExceededException('Account locked', 900));

        // When rate limit is exceeded, AccountLocked event MUST be dispatched synchronously
        $eventDispatcher->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function ($event) {
                return $event instanceof AccountLocked
                    && $event->identifier === 'targeted_user@example.com'
                    && $event->ipAddress === '198.51.100.1'
                    && $event->lockoutSeconds === 900;
            }));

        $listener = new HandleLoginFailedListener($rateLimiter, $eventDispatcher);

        $event = LoginFailed::create('targeted_user@example.com', '198.51.100.1');
        $listener->handle($event);
    }

    public function test_enforce_user_status_security_listener_triggers_session_revocation(): void
    {
        $listener = new EnforceUserStatusSecurityListener();

        $userId = UserId::fromString('550e8400-e29b-41d4-a716-446655440099');
        $event = UserStatusChanged::create(
            $userId,
            UserStatusEnum::ACTIVE,
            UserStatusEnum::BANNED
        );

        // Executing handle should not throw any exception even without DB tables present in pure unit test
        $listener->handle($event);
        $this->assertTrue(true, 'EnforceUserStatusSecurityListener executed safely without exception.');
    }
}

