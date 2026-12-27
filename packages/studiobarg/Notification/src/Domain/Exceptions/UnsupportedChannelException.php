<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class UnsupportedChannelException extends Exception
{
    public static function forChannel(string $channel): self
    {
        return new self("No channel strategy registered for [{$channel}].");
    }
}
