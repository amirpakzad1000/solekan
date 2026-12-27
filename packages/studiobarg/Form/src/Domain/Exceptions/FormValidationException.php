<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Exceptions;

use RuntimeException;

class FormValidationException extends RuntimeException
{
    public function __construct(
        public readonly array $errors,
        string $message = 'Form data validation failed.'
    ) {
        parent::__construct($message);
    }
}

