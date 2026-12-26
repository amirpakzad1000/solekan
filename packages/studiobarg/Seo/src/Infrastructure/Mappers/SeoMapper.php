<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Mappers;

use Studiobarg\Seo\Domain\Entities\SeoMeta;

final class SeoMapper
{
    public function toArray(SeoMeta $seoMeta): array
    {
        return [
            'id' => $seoMeta->id(),
            'seoable_id' => $seoMeta->seoableId(),
            'seoable_type' => $seoMeta->seoableType(),
            'context' => $seoMeta->context()->value,
            'locale' => $seoMeta->locale(),
            'slug' => $seoMeta->slug(),
            'meta_title' => $seoMeta->metaTitle()?->value(),
            'meta_description' => $seoMeta->metaDescription()?->value(),
            'meta_keywords' => $seoMeta->metaKeywords(),
            'canonical' => $seoMeta->canonical()?->value(),
            'robots' => $seoMeta->robots(),
            'hreflang' => $seoMeta->hreflang(),
            'og' => $seoMeta->og(),
            'twitter' => $seoMeta->twitter(),
            'structured_data' => $seoMeta->structuredData(),
            'schema_type' => $seoMeta->schemaType(),
            'sitemap_priority' => $seoMeta->sitemapPriority(),
            'sitemap_changefreq' => $seoMeta->sitemapChangefreq(),
            'is_active' => $seoMeta->isActive(),
            'is_indexable' => $seoMeta->isIndexable(),
            'created_at' => $seoMeta->createdAt()->format('Y-m-d H:i:s'),
            'updated_at' => $seoMeta->updatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}

