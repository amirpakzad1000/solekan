<?php

namespace Studiobarg\Portfolio\Domain\Exceptions;

class SectionOwnershipException extends \DomainException
{
    public function __construct(string $sectionId, string $portfolioId)
    {
        parent::__construct(
            "Section [{$sectionId}] does not belong to portfolio [{$portfolioId}]."
        );
    }
}
