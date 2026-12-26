<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Handlers;

use Studiobarg\Seo\Application\Queries\GetSeoForPageQuery;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;

final class GetSeoForPageHandler
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository
    ) {
    }

    public function handle(GetSeoForPageQuery $query): ?array
    {
        $seoMeta = $this->repository->findBySlugAndContext($query->slug, $query->context);

        if ($seoMeta === null) {
            return null;
        }

        return [
            'id' => $seoMeta->id(),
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
            'is_indexable' => $seoMeta->isIndexable(),
        ];

    }
}

