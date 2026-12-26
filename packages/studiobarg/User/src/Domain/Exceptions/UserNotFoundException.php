<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use Exception;

/**
 * Domain Exception: User Not Found
 */
final class UserNotFoundException extends Exception
{
    public static function byId(string $id): self
    {
        return new self("User with ID {$id} not found.");
    }

    public static function byEmail(string $email): self
    {
        return new self("User with email {$email} not found.");
    }

    public static function byMobile(string $mobile): self
    {
        return new self("User with mobile {$mobile} not found.");
    }
}

