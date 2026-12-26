<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use Exception;

/**
 * Domain Exception: Rate Limit Exceeded
 */
final class RateLimitExceededException extends Exception
{
    public function __construct(
        string $message = "Rate limit exceeded. Please try again later.",
        public readonly ?int $retryAfter = null
    ) {
        parent::__construct($message);
    }
}

