<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Commands;

final class MarkAllAsReadCommand
{
    public function __construct(
        public readonly string $recipientId,
    ) {}
}
