<?php

namespace Studiobarg\Portfolio\Domain\Exceptions;

class PortfolioNotFoundException extends \DomainException
{
    public function __construct(string $portfolioId)
    {
        parent::__construct("Portfolio with ID [{$portfolioId}] was not found.");
    }
}
