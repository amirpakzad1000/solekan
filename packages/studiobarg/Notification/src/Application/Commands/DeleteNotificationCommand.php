<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Commands;

final class DeleteNotificationCommand
{
    public function __construct(
        public readonly string $notificationId,
        public readonly string $recipientId,
    ) {}
}
