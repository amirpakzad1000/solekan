<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Events;

use Studiobarg\User\Domain\Events\LoginAttempted;
use Studiobarg\User\Domain\Events\UserRegistered;
use Illuminate\Support\Facades\Log;

/**
 * Event Listener: Log User Activity
 * 
 * Logs user activities for audit purposes.
 */
final class LogUserActivityListener
{
    public function handleUserRegistered(UserRegistered $event): void
    {
        Log::info('User registered', [
            'user_id' => $event->userId->value(),
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
        ]);
    }

    public function handleLoginAttempted(LoginAttempted $event): void
    {
        Log::info('Login attempted', [
            'user_id' => $event->userId?->value(),
            'identifier' => $event->identifier,
            'successful' => $event->successful,
            'ip_address' => $event->ipAddress,
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
        ]);
    }
}

