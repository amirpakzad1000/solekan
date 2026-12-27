<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Exceptions;

use Exception;

final class ChannelDisabledException extends Exception
{
    public static function forUser(string $userId, string $channel): self
    {
        return new self("Channel [{$channel}] is disabled for user [{$userId}].");
    }
}
