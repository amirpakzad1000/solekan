<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Queries;

final class GetUnreadCountQuery
{
    public function __construct(
        public readonly string $recipientId,
    ) {}
}
