<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class NotificationLogNotFoundException extends Exception
{
    public static function byProviderReferenceId(string $providerReferenceId): self
    {
        return new self("Notification log with provider reference [{$providerReferenceId}] was not found.");
    }
}
