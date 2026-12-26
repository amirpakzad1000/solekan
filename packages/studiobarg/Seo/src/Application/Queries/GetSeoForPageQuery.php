<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Queries;

final readonly class GetSeoForPageQuery
{
    public function __construct(
        public string $slug,
        public string $context
    ) {
    }
}

