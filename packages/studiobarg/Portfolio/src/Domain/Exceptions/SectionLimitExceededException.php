<?php

namespace Studiobarg\Portfolio\Domain\Exceptions;

class SectionLimitExceededException extends \DomainException
{
    public function __construct(int $maxLimit = 50)
    {
        parent::__construct(
            "Cannot add more sections. The maximum limit of [{$maxLimit}] sections has been reached."
        );
    }
}
