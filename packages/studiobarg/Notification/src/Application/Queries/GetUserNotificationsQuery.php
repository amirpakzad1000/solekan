<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Queries;

final class GetUserNotificationsQuery
{
    public function __construct(
        public readonly ?string $recipientId = null,
        public readonly int $page = 1,
        public readonly int $perPage = 20,
        public readonly bool $unreadOnly = false,
        public readonly ?string $channel = null,
        public readonly ?string $status = null,
    ) {}
}
