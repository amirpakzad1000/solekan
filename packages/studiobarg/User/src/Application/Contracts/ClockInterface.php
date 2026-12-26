<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

interface ClockInterface
{
    public function now(): \DateTimeImmutable;
    public function timestamp(): int;
}
