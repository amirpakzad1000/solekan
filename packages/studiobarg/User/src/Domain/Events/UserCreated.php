<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

use Studiobarg\User\Domain\ValueObjects\UserId;

final class UserCreated
{
    public function __construct(
        public readonly UserId $userId,
        public readonly string $name,
        public readonly string $email
    ) {
    }
}

