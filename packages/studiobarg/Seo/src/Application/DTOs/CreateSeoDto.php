<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final readonly class CreateSeoDto
{
    public SeoContextType $context;

    public function __construct(
        public string $seoableId,
        public string $seoableType,
        SeoContextType|string $context,
        public string $slug,
        public ?string $metaTitle = null,
        public ?string $metaDescription = null,
        public array $metaKeywords = [],
        public ?string $canonical = null,
        public string $robots = 'index,follow',
        public array $hreflang = [],
        public array $og = [],
        public array $twitter = [],
        public array $structuredData = [],
        public ?string $schemaType = null,
        public float $sitemapPriority = 0.5,
        public string $sitemapChangefreq = 'weekly',
        public bool $isActive = true,
        public string $locale = 'fa'
    ) {
        $this->context = $context instanceof SeoContextType ? $context : SeoContextType::fromString($context);
    }
}

