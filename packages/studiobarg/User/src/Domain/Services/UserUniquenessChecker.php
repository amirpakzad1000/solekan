<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Services;

use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;

/**
 * Domain Service: User Uniqueness Checker
 * 
 * Checks if user identifiers (email, mobile, username) are unique.
 */
final class UserUniquenessChecker
{
    public function __construct(
        private readonly UserRepositoryInterface $repository
    ) {
    }

    public function isEmailUnique(Email $email): bool
    {
        return $this->repository->findByEmail($email) === null;
    }

    public function isMobileUnique(Mobile $mobile): bool
    {
        return $this->repository->findByMobile($mobile) === null;
    }

    public function isUsernameUnique(Username $username): bool
    {
        return $this->repository->findByUsername($username) === null;
    }
}

