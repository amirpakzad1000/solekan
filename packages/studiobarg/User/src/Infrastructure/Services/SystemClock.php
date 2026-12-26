<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Studiobarg\User\Application\Contracts\ClockInterface;

final class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    public function timestamp(): int
    {
        return time();
    }
}
