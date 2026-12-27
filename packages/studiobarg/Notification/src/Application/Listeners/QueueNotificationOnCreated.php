<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Studiobarg\Notification\Application\Contracts\NotificationDispatcherInterface;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationCreatedIntegration;
use Studiobarg\Notification\Domain\Events\NotificationCreated;

/**
 * EDA bridge: integration event → async dispatcher (queue job bound in Infrastructure).
 */
final class QueueNotificationOnCreated
{
    public function __construct(
        private readonly NotificationDispatcherInterface $dispatcher,
    ) {}

    public function handle(NotificationCreated|NotificationCreatedIntegration $event): void
    {
        $this->dispatcher->dispatch($event->notificationId);
    }
}
