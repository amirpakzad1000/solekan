<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Adapters;

use Illuminate\Support\Facades\DB;
use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;

final class PageSitemapUrlResolver implements SitemapUrlResolverInterface
{
    public function resolveUrl(string $slug, string $locale): string
    {
        $cleanSlug = ltrim($slug, '/');

        // Strip any redundant leading locale prefix if already present
        if (str_starts_with($cleanSlug, "{$locale}/")) {
            $cleanSlug = substr($cleanSlug, strlen("{$locale}/"));
        }

        return "/{$locale}/{$cleanSlug}";
    }

    /**
     * @param array<string> $modelIds
     * @param string $locale
     * @return array<string, string>
     */
    public function batchResolveSlugs(array $modelIds, string $locale): array
    {
        if (empty($modelIds)) {
            return [];
        }

        // Fast query without runtime schema introspection
        $slugs = DB::table('slugs')
            ->whereIn('model_id', $modelIds)
            ->where('model_type', 'page')
            ->where('locale', $locale)
            ->where('status', 'active')
            ->pluck('slug', 'model_id')
            ->toArray();

        return $slugs;
    }
}
