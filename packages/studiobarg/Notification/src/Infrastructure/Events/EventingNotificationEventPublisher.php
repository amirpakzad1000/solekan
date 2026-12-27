<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Events;

use Eventing\Contracts\EventBusInterface;
use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationCreatedIntegration;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationSentIntegration;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationFailedIntegration;
use Studiobarg\Notification\Application\IntegrationEvents\NotificationReadIntegration;
use Studiobarg\Notification\Domain\Events\NotificationCreated;
use Studiobarg\Notification\Domain\Events\NotificationSent;
use Studiobarg\Notification\Domain\Events\NotificationFailed;
use Studiobarg\Notification\Domain\Events\NotificationRead;
use InvalidArgumentException;

final readonly class EventingNotificationEventPublisher implements NotificationEventPublisherInterface
{
    public function __construct(private EventBusInterface $bus) {}

    public function publish(object $event): void
    {
        $integration = match (true) {
            $event instanceof NotificationCreated => new NotificationCreatedIntegration($event->notificationId, $event->recipientId, $event->channel),
            $event instanceof NotificationSent => new NotificationSentIntegration($event->notificationId, $event->channel),
            $event instanceof NotificationFailed => new NotificationFailedIntegration($event->notificationId, $event->channel, $event->reason),
            $event instanceof NotificationRead => new NotificationReadIntegration($event->notificationId, $event->recipientId),
            default => throw new InvalidArgumentException('Unsupported notification event.'),
        };
        $this->bus->publish($integration);
    }
}
