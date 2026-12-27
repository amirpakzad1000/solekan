<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Events;

final class NotificationFailed
{
    public function __construct(
        public readonly string $notificationId,
        public readonly string $channel,
        public readonly string $reason,
    ) {}
}
