<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use Exception;

/**
 * Domain Exception: OTP Expired
 */
final class OtpExpiredException extends Exception
{
    public function __construct(string $message = "OTP code has expired.")
    {
        parent::__construct($message);
    }
}

