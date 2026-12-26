<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

final class LoginFailed
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $ipAddress,
        public readonly \DateTimeInterface $occurredAt
    ) {
    }

    public static function create(string $identifier, string $ipAddress): self
    {
        return new self($identifier, $ipAddress, new \DateTime());
    }
}

