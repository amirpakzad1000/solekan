<?php

namespace Studiobarg\Portfolio\Infrastructure\Exceptions;

class MediaUploadException extends \RuntimeException
{
    public function __construct(string $message = 'Media upload failed.', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
