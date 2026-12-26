<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Exception;
use Studiobarg\Seo\Application\DTOs\BreadcrumbItem;
use Studiobarg\Seo\Domain\Entities\SeoMeta;

final class JsonLdBuilder
{
    public function __construct(private readonly ?\Studiobarg\Seo\Domain\Contracts\SeoPathResolverInterface $paths = null) {}

    private function metaUrl(SeoMeta $meta): string
    {
        return $meta->canonical()?->value() ?? rtrim((string) config('seo.base_url', config('app.url')), '/')
            . ($this->paths?->path($meta->context()->value, $meta->slug(), $meta->locale())
                ?? $this->buildPath($meta->context()->value, $meta->slug()));
    }

    public function build(SeoMeta $seoMeta, array $entityData = []): array
    {
        if ($seoMeta->schemaType() !== null) {
            return match ($seoMeta->schemaType()) {
                'service' => $this->buildServiceSchema($seoMeta, $entityData),
                'article' => $this->buildArticleSchema($seoMeta, $entityData),
                'brand' => $this->buildBrandSchema($seoMeta, $entityData),
                'category' => $this->buildCategorySchema($seoMeta, $entityData),
                'breadcrumb' => $this->buildBreadcrumbSchema($seoMeta, $entityData),
                default => $this->buildBasicSchema($seoMeta),
            };
        }

        return $this->buildBasicSchema($seoMeta);
    }

    public function buildServiceSchema(SeoMeta $seoMeta, array $entityData): array
    {
        $baseUrl = config('app.url');
        $url = $this->metaUrl($seoMeta);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $seoMeta->metaTitle()?->value() ?? $entityData['name'] ?? 'Service',
            'description' => $seoMeta->metaDescription()?->value() ?? $entityData['description'] ?? '',
            'url' => $url,
        ];

        if (isset($entityData['image'])) {
            $schema['image'] = is_array($entityData['image']) ? $entityData['image'] : [$entityData['image']];
        }


        if (isset($entityData['gtin'])) {
            $schema['gtin'] = $entityData['gtin'];
        }

        if (isset($entityData['price'])) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => $entityData['price'],
                'availability' => $entityData['availability'] ?? 'https://schema.org/InStock',
                'url' => $url,
            ];
        }

        if (isset($entityData['aggregateRating'])) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $entityData['aggregateRating']['ratingValue'] ?? 0,
                'reviewCount' => $entityData['aggregateRating']['reviewCount'] ?? 0,
            ];
        }

        return $schema;
    }

    /**
     * @throws Exception
     */
    private function buildArticleSchema(SeoMeta $seoMeta, array $entityData): array
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $locale = app()->getLocale() ?: 'fa';
        $url = $this->metaUrl($seoMeta);

        $headline = $seoMeta->metaTitle()?->value()
            ?? ($entityData['title'] ?? $entityData['headline'] ?? 'Article');

        $descriptionCandidate =
            $seoMeta->metaDescription()?->value()
            ?? ($entityData['excerpt'] ?? $entityData['short_description'] ?? $entityData['description'] ?? $entityData['body'] ?? '');
        $description = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $descriptionCandidate)) ?? strip_tags((string) $descriptionCandidate));

        $image = $entityData['image']
            ?? $entityData['banner']
            ?? $entityData['thumbnail']
            ?? null;

        $authorName = null;
        if (isset($entityData['author']) && is_array($entityData['author'])) {
            $authorName = $entityData['author']['name'] ?? null;
        } elseif (isset($entityData['author']) && is_string($entityData['author'])) {
            $authorName = $entityData['author'];
        } elseif (isset($entityData['author_name'])) {
            $authorName = $entityData['author_name'];
        } elseif (isset($entityData['author']['name'])) {
            $authorName = $entityData['author']['name'];
        }

        $publishedAt = $entityData['published_at'] ?? $entityData['publishedAt'] ?? null;
        $updatedAt = $entityData['updated_at'] ?? $entityData['updatedAt'] ?? null;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'headline' => $headline,
            'description' => mb_substr($description !== '' ? $description : ($locale === 'fa' ? 'مطالعه مقاله' : 'Read article'), 0, 160),
            'url' => $url,
            'publisher' => [
                '@type' => 'Organization',
                'name' => (string) config('seo.schema.organization.name', config('app.name', 'Laravel')),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => config('seo.schema.organization.logo') ? asset(config('seo.schema.organization.logo')) : null,
                ],
            ],
        ];

        if (empty($schema['publisher']['logo']['url'])) { unset($schema['publisher']['logo']); }

        if ($authorName) {
            $schema['author'] = [
                '@type' => 'Person',
                'name' => $authorName,
            ];
        }

        if ($publishedAt !== null && $publishedAt !== '') {
            $schema['datePublished'] = $this->normalizeIso8601Date($publishedAt);
        }

        if ($updatedAt !== null && $updatedAt !== '') {
            $schema['dateModified'] = $this->normalizeIso8601Date($updatedAt);
        } elseif ($publishedAt !== null && $publishedAt !== '') {
            $schema['dateModified'] = $this->normalizeIso8601Date($publishedAt);
        }

        if ($image !== null && $image !== '') {
            $schema['image'] = is_array($image) ? array_values($image) : [$image];
        }

        $breadcrumb = $this->buildArticleBreadcrumbList($baseUrl, $locale, $url, $headline);
        if ($breadcrumb !== null) {
            return [
                '@context' => 'https://schema.org',
                '@graph' => [$schema, $breadcrumb],
            ];
        }

        return $schema;
    }

    /**
     * Normalize a date value to ISO 8601 string (e.g. 2024-01-15T10:30:00+00:00).
     * @throws Exception
     */
    private function normalizeIso8601Date(mixed $value): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}(T|\s)/', $value)) {
            $dt = \DateTime::createFromFormat(\DateTimeInterface::ATOM, $value)
                ?: \DateTime::createFromFormat('Y-m-d H:i:s', $value)
                ?: new \DateTime($value);
            return $dt ? $dt->format('c') : (string) $value;
        }
        if (is_object($value) && method_exists($value, 'format')) {
            return $value->format('c');
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        return $ts > 0 ? date('c', $ts) : (string) $value;
    }

    /**
     * Build BreadcrumbList for article: Home -> Articles -> [Article title].
     * Labels match current locale (fa/en).
     */
    private function buildArticleBreadcrumbList(string $baseUrl, string $locale, string $articleUrl, string $articleName): array
    {
        $prefix = config('seo.locale_prefix', false) ? '/' . $locale : '';
        $homeUrl = $baseUrl . $prefix . '/';
        $articlesUrl = $baseUrl . ($this->paths?->path('article', '', $locale) ?? $prefix . '/articles');
        $homeLabel = $locale === 'fa' ? 'خانه' : 'Home';
        $articlesLabel = $locale === 'fa' ? 'مقالات' : 'Articles';

        $itemListElement = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => $homeLabel, 'item' => $homeUrl],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $articlesLabel, 'item' => $articlesUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $articleName, 'item' => $articleUrl],
        ];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $itemListElement,
        ];
    }

    /**
     * Build path with locale prefix for canonical/JSON-LD URLs.
     */
    private function buildPathWithLocale(string $context, string $slug, string $locale): string
    {
        $path = $this->buildPath($context, $slug);
        return '/' . $locale . $path;
    }

    private function buildBrandSchema(SeoMeta $seoMeta, array $entityData): array
    {
        $baseUrl = config('app.url');
        $url = $this->metaUrl($seoMeta);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Brand',
            'name' => $seoMeta->metaTitle()?->value() ?? $entityData['name'] ?? 'Brand',
            'description' => $seoMeta->metaDescription()?->value() ?? $entityData['description'] ?? '',
            'url' => $url,
        ];
    }

    private function buildCategorySchema(SeoMeta $seoMeta, array $entityData): array
    {
        $baseUrl = config('app.url');
        $url = $this->metaUrl($seoMeta);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seoMeta->metaTitle()?->value() ?? $entityData['name'] ?? 'Category',
            'description' => $seoMeta->metaDescription()?->value() ?? $entityData['description'] ?? '',
            'url' => $url,
        ];
    }

    private function buildBreadcrumbSchema(SeoMeta $seoMeta, array $entityData): array
    {
        $baseUrl = config('app.url');
        $items = $entityData['items'] ?? [];

        $breadcrumbItems = [];
        $position = 1;

        foreach ($items as $item) {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $item['name'] ?? '',
                'item' => $item['url'] ?? '',
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ];
    }

    private function buildBasicSchema(SeoMeta $seoMeta): array
    {
        $baseUrl = config('app.url');
        $url = $this->metaUrl($seoMeta);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $seoMeta->metaTitle()?->value() ?? '',
            'description' => $seoMeta->metaDescription()?->value() ?? '',
            'url' => $url,
        ];
    }

    private function buildPath(string $context, string $slug): string
    {
        return match ($context) {
            'service' => "/services/{$slug}",
            'article' => "/articles/{$slug}",
            'category' => "/categories/{$slug}",
            'portfolio' => "/portfolios/{$slug}",
            'brand' => "/brands/{$slug}",
            'page' => "/pages/{$slug}",
            'landing' => "/{$slug}",
            default => "/{$slug}",
        };
    }

    /**
     * @param BreadcrumbItem[] $items
     */
    public function buildBreadcrumbs(array $items): array
    {
        $validItems = array_filter($items, fn($item) => !empty($item->name) && !empty($item->url));
        
        if (empty($validItems)) {
            return [];
        }

        $itemListElement = [];
        $position = 1;
        
        foreach ($validItems as $item) {
            $itemListElement[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $item->name,
                'item' => $item->url,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $itemListElement,
        ];
    }

    public function buildPortfolioListingSchema(array $portfolioData): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $portfolioData['name'] ?? 'Portfolio',
            'url' => $portfolioData['url'] ?? '',
        ];

        if (!empty($portfolioData['description'])) {
            $schema['description'] = $portfolioData['description'];
        }

        if (!empty($portfolioData['topServices'])) {
            $itemList = [];
            $position = 1;
            
            foreach ($portfolioData['topServices'] as $service) {
                if (!empty($service['url'])) {
                    $itemList[] = [
                        '@type' => 'ListItem',
                        'position' => $position++,
                        'url' => $service['url'],
                        'name' => $service['title'] ?? '',
                    ];
                }
            }

            if (!empty($itemList)) {
                $schema['mainEntity'] = [
                    '@type' => 'ItemList',
                    'itemListElement' => $itemList,
                ];
            }
        }

        return $schema;
    }


}

