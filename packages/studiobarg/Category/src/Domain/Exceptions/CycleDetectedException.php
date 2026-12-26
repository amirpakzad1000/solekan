<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Exceptions;

use DomainException;

final class CycleDetectedException extends DomainException
{
    public static function selfParent(string $categoryId): self
    {
        return new self("Category '{$categoryId}' cannot be its own parent.");
    }

    public static function descendantAsParent(string $categoryId, string $parentId): self
    {
        return new self("Cannot assign descendant '{$parentId}' as parent of category '{$categoryId}'.");
    }
}
