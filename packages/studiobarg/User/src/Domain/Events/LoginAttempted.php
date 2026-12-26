<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

use Studiobarg\User\Domain\ValueObjects\UserId;

final class LoginAttempted
{
    public function __construct(
        public readonly ?UserId $userId,
        public readonly string $identifier,
        public readonly bool $successful,
        public readonly string $ipAddress,
        public readonly \DateTimeInterface $occurredAt
    ) {
    }

    public static function create(
        ?UserId $userId,
        string $identifier,
        bool $successful,
        string $ipAddress
    ): self {
        return new self($userId, $identifier, $successful, $ipAddress, new \DateTime());
    }
}

