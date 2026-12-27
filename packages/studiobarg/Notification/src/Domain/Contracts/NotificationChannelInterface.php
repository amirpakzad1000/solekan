<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Contracts;

use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

/**
 * Strategy contract for delivering a notification through a specific channel.
 * Implementations live in Infrastructure (DatabaseChannel, EmailChannel, SmsChannel).
 */
interface NotificationChannelInterface
{
    public function supports(NotificationChannel $channel): bool;

    /**
     * Deliver the notification. Must throw on hard failure so the caller can markAsFailed().
     */
    public function send(NotificationMessage $notification): void;
}
