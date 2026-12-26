<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Support;

/**
 * Value object for SEO meta (Lighthouse-safe: non-empty title and description).
 */
class SeoMeta
{
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly ?string $canonicalUrl = null,
        public readonly string $robots = 'index,follow',
        /** @var array<int, array{lang: string, url: string}> */
        public readonly array $hreflangAlternates = [],
        public readonly ?string $ogTitle = null,
        public readonly ?string $ogDescription = null,
        public readonly ?string $ogUrl = null,
        public readonly ?string $ogImage = null,
        public readonly ?string $twitterCard = 'summary_large_image',
        public readonly ?string $twitterTitle = null,
        public readonly ?string $twitterDescription = null,
        public readonly string $ogType = 'website',
        public readonly ?array $jsonLd = null,
        public readonly ?string $locale = null,
    ) {
    }

    public function toViewArray(): array
    {
        return [
            'metaTitle' => $this->title,
            'metaDescription' => $this->description,
            'canonicalUrl' => $this->canonicalUrl,
            'robots' => $this->robots,
            'hreflangAlternates' => $this->hreflangAlternates,
            'ogTitle' => $this->ogTitle ?? $this->title,
            'ogDescription' => $this->ogDescription ?? $this->description,
            'ogUrl' => $this->ogUrl ?? $this->canonicalUrl,
            'ogImage' => $this->ogImage,
            'twitterCard' => $this->twitterCard,
            'twitterTitle' => $this->twitterTitle ?? $this->title,
            'twitterDescription' => $this->twitterDescription ?? $this->description,
        ];
    }
}
