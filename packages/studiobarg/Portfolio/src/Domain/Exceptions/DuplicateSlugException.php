<?php

namespace Studiobarg\Portfolio\Domain\Exceptions;

class DuplicateSlugException extends \DomainException
{
    public function __construct(string $slug)
    {
        parent::__construct("A portfolio with the slug [{$slug}] already exists.");
    }
}
