<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Events;

use DateTimeImmutable;
use DateTimeInterface;
use Studiobarg\User\Domain\Enums\UserStatus as UserStatusEnum;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\UserStatus;

/**
 * Domain Event: UserStatusChanged
 * 
 * Fired when a user's lifecycle status transitions (e.g. Active -> Banned).
 * Handled synchronously to immediately terminate active sessions and tokens.
 */
final class UserStatusChanged
{
    public function __construct(
        public readonly UserId $userId,
        public readonly UserStatus|UserStatusEnum|string $oldStatus,
        public readonly UserStatus|UserStatusEnum|string $newStatus,
        public readonly DateTimeInterface $occurredAt
    ) {
    }

    public static function create(
        UserId $userId,
        UserStatus|UserStatusEnum|string $oldStatus,
        UserStatus|UserStatusEnum|string $newStatus
    ): self {
        return new self($userId, $oldStatus, $newStatus, new DateTimeImmutable());
    }
}
