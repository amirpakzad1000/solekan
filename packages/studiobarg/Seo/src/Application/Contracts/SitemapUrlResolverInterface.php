<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Contracts;

interface SitemapUrlResolverInterface
{
    /**
     * Resolves the full or relative URL for a given slug and locale.
     *
     * @param string $slug
     * @param string $locale
     * @return string (e.g. '/articles/my-slug' or '/en/articles/my-slug')
     */
    public function resolveUrl(string $slug, string $locale): string;

    /**
     * Batch resolves locale-specific slugs for models (e.g. when locale=en uses a translated slug).
     *
     * @param array<string> $modelIds
     * @param string $locale
     * @return array<string, string> Map of modelId => localeSlug
     */
    public function batchResolveSlugs(array $modelIds, string $locale): array;
}
