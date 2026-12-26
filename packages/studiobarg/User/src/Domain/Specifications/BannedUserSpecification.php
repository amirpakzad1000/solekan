<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Specifications;

use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\ValueObjects\UserStatus;

/**
 * Specification: Banned User
 * 
 * Checks if a user is banned.
 */
final class BannedUserSpecification
{
    public function isSatisfiedBy(User $user): bool
    {
        return $user->status()->equals(UserStatus::banned());
    }
}

