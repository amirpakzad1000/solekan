<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Queries;

final readonly class GetSitemapIndexQuery
{
    public function __construct(
        public bool $activeOnly = true
    ) {
    }
}

