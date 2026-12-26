<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Domain Event: AccountLocked
 * 
 * Fired when an account is locked due to repeated failed login attempts
 * or automated brute-force protection.
 */
final class AccountLocked
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $ipAddress,
        public readonly int $lockoutSeconds,
        public readonly DateTimeInterface $occurredAt
    ) {
    }

    public static function create(string $identifier, string $ipAddress, int $lockoutSeconds = 900): self
    {
        return new self($identifier, $ipAddress, $lockoutSeconds, new DateTimeImmutable());
    }
}

