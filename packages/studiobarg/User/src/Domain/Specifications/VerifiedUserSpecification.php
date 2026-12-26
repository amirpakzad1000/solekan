<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Specifications;

use Studiobarg\User\Domain\Entities\User;

/**
 * Specification: Verified User
 * 
 * Checks if a user has verified their mobile number.
 */
final class VerifiedUserSpecification
{
    public function isSatisfiedBy(User $user): bool
    {
        return $user->isMobileVerified();
    }
}

