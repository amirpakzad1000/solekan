<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class BreadcrumbItem
{
    public function __construct(
        public string $name,
        public string $url
    ) {
    }
}
