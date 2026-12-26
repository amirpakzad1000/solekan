<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use Exception;

/**
 * Domain Exception: User Already Exists
 */
final class UserAlreadyExistsException extends Exception
{
    public static function withEmail(string $email): self
    {
        return new self("User with email {$email} already exists.");
    }

    public static function withMobile(string $mobile): self
    {
        return new self("User with mobile {$mobile} already exists.");
    }

    public static function withUsername(string $username): self
    {
        return new self("User with username {$username} already exists.");
    }
}

