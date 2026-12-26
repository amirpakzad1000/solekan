<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Events;

use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Domain\Events\AccountLocked;
use Studiobarg\User\Domain\Events\LoginFailed;
use Studiobarg\User\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\User\Domain\Services\RateLimiterInterface;

/**
 * HandleLoginFailedListener (Strictly Synchronous)
 * 
 * Security Rule:
 * MUST execute synchronously to immediately increment lockout counters
 * and trigger instant AccountLocked events when thresholds are reached.
 * Eventual consistency / queued execution is strictly prohibited.
 */
final class HandleLoginFailedListener
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_SECONDS = 900; // 15 minutes

    public function __construct(
        private readonly RateLimiterInterface $rateLimiter,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    public function handle(LoginFailed $event): void
    {
        $key = 'failed_login:' . md5(strtolower($event->identifier) . ':' . $event->ipAddress);

        try {
            $this->rateLimiter->attempt($key, self::MAX_FAILED_ATTEMPTS, self::LOCKOUT_SECONDS);
        } catch (RateLimitExceededException) {
            $this->logWarning('Security Alert: Account lockout triggered after repeated failed login attempts.', [
                'identifier' => $event->identifier,
                'ip_address' => $event->ipAddress,
                'lockout_seconds' => self::LOCKOUT_SECONDS,
            ]);

            if ($this->eventDispatcher) {
                $this->eventDispatcher->dispatch(AccountLocked::create(
                    identifier: $event->identifier,
                    ipAddress: $event->ipAddress,
                    lockoutSeconds: self::LOCKOUT_SECONDS
                ));
            }
            return;
        }

        $this->logWarning('Security Notice: Failed login attempt recorded.', [
            'identifier' => $event->identifier,
            'ip_address' => $event->ipAddress,
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
        ]);
    }

    private function logWarning(string $message, array $context): void
    {
        if ($this->logger !== null) {
            $this->logger->warning($message, $context);
            return;
        }

        if (class_exists(Facade::class) && Facade::getFacadeApplication() !== null) {
            try {
                Log::warning($message, $context);
            } catch (\Throwable) {
            }
        }
    }
}
