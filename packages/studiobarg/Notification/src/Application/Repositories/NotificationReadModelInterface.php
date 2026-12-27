<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Repositories;

use Studiobarg\Notification\Application\DTOs\NotificationDTO;
use Studiobarg\Notification\Application\DTOs\PaginatedNotificationsDTO;
use Studiobarg\Notification\Application\Queries\GetUserNotificationsQuery;

/**
 * CQRS read-side port. Implemented in Infrastructure; never used by write handlers.
 */
interface NotificationReadModelInterface
{
    public function paginateForUser(GetUserNotificationsQuery $query): PaginatedNotificationsDTO;

    public function findById(string $notificationId): ?NotificationDTO;

    public function countUnread(string $recipientId): int;
}
