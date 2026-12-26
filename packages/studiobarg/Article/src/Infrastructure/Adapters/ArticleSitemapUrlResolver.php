<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface;
use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;
use Studiobarg\Seo\Application\Contracts\ContentSeoStateProviderInterface;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

final class ArticleSitemapUrlResolver implements SitemapUrlResolverInterface, ContentSeoStateProviderInterface
{
    public function __construct(
        private readonly ArticleSlugResolverInterface $slugResolver,
        private readonly ?ArticleSeoStateQuery $stateQuery = null,
    ) {
    }

    public function resolveUrl(string $slug, string $locale): string
    {
        $cleanSlug = ArticleModel::toRouteSlug($slug, $locale);
        return "/{$locale}/articles/{$cleanSlug}";
    }

    public function states(?string $locale = null, bool $publicOnly = true, bool $includeSchema = false): iterable
    {
        yield from ($this->stateQuery ?? app(ArticleSeoStateQuery::class))->states($locale, $publicOnly, $includeSchema);
    }

    /**
     * @param array<string> $modelIds
     * @param string $locale
     * @return array<string, string>
     */
    public function batchResolveSlugs(array $modelIds, string $locale): array
    {
        return $this->slugResolver->batchResolveSlugsForLocale($modelIds, $locale);
    }
}
