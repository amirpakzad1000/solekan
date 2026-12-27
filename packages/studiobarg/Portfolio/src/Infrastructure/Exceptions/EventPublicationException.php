<?php

namespace Studiobarg\Portfolio\Infrastructure\Exceptions;

class EventPublicationException extends \RuntimeException
{
    public function __construct(string $message = 'Failed to publish event.', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
