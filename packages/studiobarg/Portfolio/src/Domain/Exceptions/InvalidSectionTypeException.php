<?php

namespace Studiobarg\Portfolio\Domain\Exceptions;

class InvalidSectionTypeException extends \DomainException
{
    public function __construct(string $invalidType, array $allowedTypes)
    {
        $allowed = implode(', ', $allowedTypes);

        parent::__construct(
            "Invalid section type [{$invalidType}]. Allowed types are: [{$allowed}]."
        );
    }
}
