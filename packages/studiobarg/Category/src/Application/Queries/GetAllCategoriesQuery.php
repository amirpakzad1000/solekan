<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Queries;

use Studiobarg\Category\Domain\ValueObjects\Context;

final class GetAllCategoriesQuery
{
    public readonly Context $context;
    public readonly string $locale;
    public readonly bool $includeInactive;
    public readonly bool $tree;

    public function __construct(
        Context $context,
        string $locale,
        bool $tree = true,
        bool $includeInactive = false
    ) {
        $this->context = $context;
        $this->locale = $locale;
        $this->tree = $tree;
        $this->includeInactive = $includeInactive;
    }
}
