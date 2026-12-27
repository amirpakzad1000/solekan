<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class TrackingCodeNotFoundException extends Exception
{
    public static function byCode(string $code): self
    {
        return new self("No notification matches tracking code {$code}.");
    }
}
