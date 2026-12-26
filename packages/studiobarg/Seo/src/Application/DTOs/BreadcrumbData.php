<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class BreadcrumbData
{
    public function __construct(
        public ?string $cityName = null,
        public ?string $cityUrl = null,
        public ?string $neighborhoodName = null,
        public ?string $neighborhoodUrl = null,
        public ?string $currentPageName = null,
        public ?string $currentPageUrl = null
    ) {
    }
}
