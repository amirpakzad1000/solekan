<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Exceptions;

use RuntimeException;

class RateLimitExceededException extends RuntimeException
{
    public function __construct(
        public readonly int $availableInSeconds,
        string $message = 'Too many attempts. Rate limit exceeded.'
    ) {
        parent::__construct($message);
    }
}

