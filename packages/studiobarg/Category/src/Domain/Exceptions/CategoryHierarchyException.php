<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Exceptions;

use DomainException;

final class CategoryHierarchyException extends DomainException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
