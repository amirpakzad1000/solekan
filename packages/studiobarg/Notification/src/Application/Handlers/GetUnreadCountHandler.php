<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Queries\GetUnreadCountQuery;
use Studiobarg\Notification\Application\Repositories\NotificationReadModelInterface;

final class GetUnreadCountHandler
{
    public function __construct(
        private readonly NotificationReadModelInterface $readModel,
    ) {}

    public function handle(GetUnreadCountQuery $query): int
    {
        return $this->readModel->countUnread($query->recipientId);
    }
}
