<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Queries;

final class GetNotificationByIdQuery
{
    public function __construct(
        public readonly string $notificationId,
        public readonly ?string $recipientId = null,
    ) {}
}
