<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Queries;

final class GetNotificationSettingsQuery
{
    public function __construct(
        public readonly string $userId,
    ) {}
}
