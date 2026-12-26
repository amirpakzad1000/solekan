<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class UpdateSeoDto
{
    public function __construct(
        public ?string $slug = null,
        public ?string $metaTitle = null,
        public ?string $metaDescription = null,
        public ?array $metaKeywords = null,
        public ?string $canonical = null,
        public ?string $robots = null,
        public ?array $hreflang = null,
        public ?array $og = null,
        public ?array $twitter = null,
        public ?array $structuredData = null,
        public ?string $schemaType = null,
        public ?float $sitemapPriority = null,
        public ?string $sitemapChangefreq = null,
        public ?bool $isActive = null
    ) {
    }
}

