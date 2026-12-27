<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Events;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;

final readonly class LaravelNotificationEventPublisher implements NotificationEventPublisherInterface
{
    public function __construct(private Dispatcher $events) {}

    public function publish(object $event): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => $this->events->dispatch($event));
            return;
        }

        $this->events->dispatch($event);
    }
}
