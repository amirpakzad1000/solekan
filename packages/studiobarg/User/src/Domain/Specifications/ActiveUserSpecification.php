<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Specifications;

use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\ValueObjects\UserStatus;

/**
 * Specification: Active User
 * 
 * Checks if a user is active (status is active and isActive flag is true).
 */
final class ActiveUserSpecification
{
    public function isSatisfiedBy(User $user): bool
    {
        return $user->status()->equals(UserStatus::active()) 
            && $user->isActive();
    }
}

