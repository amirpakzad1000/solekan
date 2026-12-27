<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class InvalidTrackingTargetException extends Exception
{
    public static function forCode(string $code): self
    {
        return new self("Tracking request for code {$code} carries no valid http(s) target.");
    }
}
