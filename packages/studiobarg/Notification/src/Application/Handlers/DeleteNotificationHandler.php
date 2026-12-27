<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Commands\DeleteNotificationCommand;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;

final class DeleteNotificationHandler
{
    public function __construct(
        private readonly NotificationRepositoryInterface $repository,
    ) {}

    public function handle(DeleteNotificationCommand $command): void
    {
        $notification = $this->repository->findById($command->notificationId);

        if ($notification === null) {
            throw NotificationNotFoundException::byId($command->notificationId);
        }

        if ($notification->getRecipient()->getUserId() !== $command->recipientId) {
            throw NotificationNotFoundException::byId($command->notificationId);
        }

        $this->repository->delete($command->notificationId);
    }
}
