<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Studiobarg\Notification\Application\Commands\MarkAsReadCommand;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Events\NotificationRead;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;

final class MarkAsReadHandler
{
    public function __construct(
        private readonly NotificationRepositoryInterface $repository,
        private readonly NotificationEventPublisherInterface $eventBus,
    ) {}

    public function handle(MarkAsReadCommand $command): void
    {
        $notification = $this->repository->findById($command->notificationId);

        if ($notification === null) {
            throw NotificationNotFoundException::byId($command->notificationId);
        }

        if ($notification->getRecipient()->getUserId() !== $command->recipientId) {
            throw NotificationNotFoundException::byId($command->notificationId);
        }

        $notification->markAsRead();
        $this->repository->save($notification);
        $this->publishDomainEvents($notification);
    }

    private function publishDomainEvents(NotificationMessage $notification): void
    {
        foreach ($notification->pullEvents() as $event) {
            if ($event instanceof NotificationRead) {
                $this->eventBus->publish($event);
            }
        }
    }
}
