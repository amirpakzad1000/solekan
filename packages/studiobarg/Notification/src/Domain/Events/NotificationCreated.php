<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Events;

final class NotificationCreated
{
    public function __construct(
        public readonly string $notificationId,
        public readonly string $recipientId,
        public readonly string $channel,
    ) {}
}
