<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\DTOs\PaginatedNotificationsDTO;
use Studiobarg\Notification\Application\Queries\GetUserNotificationsQuery;
use Studiobarg\Notification\Application\Repositories\NotificationReadModelInterface;

final class GetUserNotificationsHandler
{
    public function __construct(
        private readonly NotificationReadModelInterface $readModel,
    ) {}

    public function handle(GetUserNotificationsQuery $query): PaginatedNotificationsDTO
    {
        return $this->readModel->paginateForUser($query);
    }
}
