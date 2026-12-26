<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\ReadModels;

final readonly class SeoReadModel
{
    public function __construct(
        public string $slug,
        public ?string $metaTitle,
        public ?string $metaDescription,
        public array $metaKeywords,
        public ?string $canonical,
        public string $robots,
        public array $hreflang,
        public array $og,
        public array $twitter,
        public array $structuredData,
        public ?string $schemaType,
        public bool $shouldIndex,
        public bool $shouldFollow,
        public bool $shouldIncludeInSitemap,
        public float $sitemapPriority,
        public string $sitemapChangefreq,
        public ?array $jsonLd = null,
        public ?array $internalLinks = null,
        public bool $isExpired = false
    ) {
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'meta_keywords' => $this->metaKeywords,
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'hreflang' => $this->hreflang,
            'og' => $this->og,
            'twitter' => $this->twitter,
            'structured_data' => $this->structuredData,
            'schema_type' => $this->schemaType,
            'should_index' => $this->shouldIndex,
            'should_follow' => $this->shouldFollow,
            'should_include_in_sitemap' => $this->shouldIncludeInSitemap,
            'sitemap_priority' => $this->sitemapPriority,
            'sitemap_changefreq' => $this->sitemapChangefreq,
            'json_ld' => $this->jsonLd,
            'internal_links' => $this->internalLinks,
            'is_expired' => $this->isExpired,
        ];
    }
}
