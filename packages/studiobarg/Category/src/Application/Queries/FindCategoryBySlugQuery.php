<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Queries;

use Studiobarg\Category\Domain\ValueObjects\Context;

final class FindCategoryBySlugQuery
{
    public function __construct(
        public readonly string $slug,
        public readonly Context $context,
        public readonly ?string $locale = null,
    ) {}
}
