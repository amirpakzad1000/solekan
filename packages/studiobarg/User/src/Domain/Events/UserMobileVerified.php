<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

use Studiobarg\User\Domain\ValueObjects\UserId;

final class UserMobileVerified
{
    public function __construct(
        public readonly UserId $userId,
        public readonly \DateTimeInterface $occurredAt
    ) {
    }

    public static function create(UserId $userId): self
    {
        return new self($userId, new \DateTime());
    }
}

