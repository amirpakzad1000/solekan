<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class NotificationNotFoundException extends Exception
{
    public static function byId(string $id): self
    {
        return new self("Notification with ID {$id} not found.");
    }
}
