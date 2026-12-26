<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class ServiceInternalLinkData
{
    /**
     * @param array{name: string, url: string}|null $portfolio
     * @param array{title: string, url: string}|null $listingRoot
     * @param array<array{id: string, slug: string, title: string}> $similarService
     */
    public function __construct(
        public ?array $portfolio = null,
        public ?array $listingRoot = null,
        public array $similarService = []
    ) {
    }
}
