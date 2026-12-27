<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\DTOs\NotificationDTO;
use Studiobarg\Notification\Application\Queries\GetNotificationByIdQuery;
use Studiobarg\Notification\Application\Repositories\NotificationReadModelInterface;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;

final class GetNotificationByIdHandler
{
    public function __construct(
        private readonly NotificationReadModelInterface $readModel,
    ) {}

    public function handle(GetNotificationByIdQuery $query): NotificationDTO
    {
        $notification = $this->readModel->findById($query->notificationId);

        if ($notification === null) {
            throw NotificationNotFoundException::byId($query->notificationId);
        }

        if (
            $query->recipientId !== null
            && $notification->recipientId !== $query->recipientId
        ) {
            throw NotificationNotFoundException::byId($query->notificationId);
        }

        return $notification;
    }
}
