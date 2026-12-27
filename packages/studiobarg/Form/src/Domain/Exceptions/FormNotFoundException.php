<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Exceptions;

use RuntimeException;

class FormNotFoundException extends RuntimeException
{
    public function __construct(string $message = 'Form not found or inactive.')
    {
        parent::__construct($message);
    }
}

