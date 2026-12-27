<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Studiobarg\Notification\Application\Commands\MarkAllAsReadCommand;
use Studiobarg\Notification\Domain\Events\NotificationRead;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;

final class MarkAllAsReadHandler
{
    public function __construct(
        private readonly NotificationRepositoryInterface $repository,
        private readonly NotificationEventPublisherInterface $eventBus,
    ) {}

    public function handle(MarkAllAsReadCommand $command): int
    {
        $notifications = $this->repository->findUnreadDatabaseByRecipientId($command->recipientId);
        $marked = 0;

        foreach ($notifications as $notification) {
            $notification->markAsRead();
            $this->repository->save($notification);

            foreach ($notification->pullEvents() as $event) {
                if ($event instanceof NotificationRead) {
                    $this->eventBus->publish($event);
                }
            }

            $marked++;
        }

        return $marked;
    }
}
