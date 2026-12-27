<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Dispatchers;

use Studiobarg\Notification\Application\Contracts\NotificationDispatcherInterface;
use Studiobarg\Notification\Infrastructure\Jobs\SendNotificationJob;

/**
 * Infrastructure Queue Adapter: Dispatches notification delivery to Laravel Queue.
 * Guarantees transaction-safety via afterCommit().
 */
class QueuedNotificationDispatcher implements NotificationDispatcherInterface
{
    public function dispatch(string $notificationId): void
    {
        $pending = SendNotificationJob::dispatch($notificationId)->afterCommit();

        $queue = config('notification.queue.name');
        $connection = config('notification.queue.connection');

        if (is_string($queue) && $queue !== '') {
            $pending->onQueue($queue);
        }

        if (is_string($connection) && $connection !== '') {
            $pending->onConnection($connection);
        }
    }
}
