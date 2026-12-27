<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Commands\RetryFailedNotificationCommand;
use Studiobarg\Notification\Application\Contracts\NotificationDispatcherInterface;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;

final class RetryFailedNotificationHandler
{
    public function __construct(
        private readonly NotificationRepositoryInterface $repository,
        private readonly NotificationDispatcherInterface $dispatcher,
    ) {}

    public function handle(RetryFailedNotificationCommand $command): void
    {
        $notification = $this->repository->findById($command->notificationId);

        if ($notification === null) {
            throw NotificationNotFoundException::byId($command->notificationId);
        }

        $notification->retry();
        $this->repository->save($notification);

        $this->dispatcher->dispatch($notification->getId());
    }
}
