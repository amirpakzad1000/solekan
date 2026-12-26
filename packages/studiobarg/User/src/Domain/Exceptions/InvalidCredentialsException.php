<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use Exception;

/**
 * Domain Exception: Invalid Credentials
 */
final class InvalidCredentialsException extends Exception
{
    public function __construct(string $message = "Invalid credentials provided.")
    {
        parent::__construct($message);
    }
}

