<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Contracts;

/**
 * Application port for async delivery. Infrastructure binds this to a queued job.
 */
interface NotificationDispatcherInterface
{
    public function dispatch(string $notificationId): void;
}
