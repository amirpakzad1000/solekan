<?php

namespace Studiobarg\Portfolio\Infrastructure\Exceptions;

class PersistenceException extends \RuntimeException
{
    public function __construct(string $message = 'A persistence error occurred.', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
