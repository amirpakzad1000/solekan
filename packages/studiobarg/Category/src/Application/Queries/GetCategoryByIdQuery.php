<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Queries;

final class GetCategoryByIdQuery
{
    public function __construct(
        public readonly string $id
    ) {
    }
}

