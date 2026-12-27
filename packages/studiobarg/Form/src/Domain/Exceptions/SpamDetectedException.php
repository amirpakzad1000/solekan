<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Exceptions;

use RuntimeException;

class SpamDetectedException extends RuntimeException
{
    public function __construct(string $message = 'Spam submission detected.')
    {
        parent::__construct($message);
    }
}

