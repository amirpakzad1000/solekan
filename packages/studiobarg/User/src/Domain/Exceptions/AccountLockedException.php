<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use Exception;

/**
 * Domain Exception: Account Locked
 */
final class AccountLockedException extends Exception
{
    public function __construct(
        string $message = "Account has been locked due to multiple failed login attempts.",
        public readonly ?int $unlockAfter = null
    ) {
        parent::__construct($message);
    }
}

