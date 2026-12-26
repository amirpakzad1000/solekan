<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Events;

use Illuminate\Support\Facades\Log;
use Studiobarg\User\Domain\Events\AccountLocked;

/**
 * HandleAccountLockedListener (Strictly Synchronous)
 * 
 * Synchronous audit logging for account lockout events.
 */
final class HandleAccountLockedListener
{
    public function handle(AccountLocked $event): void
    {
        Log::critical('SECURITY INCIDENT: Brute-force protection locked identifier.', [
            'identifier' => $event->identifier,
            'ip_address' => $event->ipAddress,
            'lockout_seconds' => $event->lockoutSeconds,
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
        ]);
    }
}

