<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Adapters;

use Illuminate\Support\Facades\DB;
use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;

final class PortfolioSitemapUrlResolver implements SitemapUrlResolverInterface
{
    public function resolveUrl(string $slug, string $locale): string
    {
        $cleanSlug = ltrim($slug, '/');

        // Strip any redundant leading prefix if already stored in slug
        if (str_starts_with($cleanSlug, "{$locale}/portfolios/")) {
            $cleanSlug = substr($cleanSlug, strlen("{$locale}/portfolios/"));
        } elseif (str_starts_with($cleanSlug, 'portfolios/')) {
            $cleanSlug = substr($cleanSlug, strlen('portfolios/'));
        }

        return "/{$locale}/portfolios/{$cleanSlug}";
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
            ->where('model_type', 'portfolio')
            ->where('locale', $locale)
            ->where('status', 'active')
            ->pluck('slug', 'model_id')
            ->toArray();

        // Check if any missing
        $missingIds = array_diff($modelIds, array_keys($slugs));
        if (!empty($missingIds)) {
            $portfolioSlugs = DB::table('portfolios')
                ->whereIn('id', $missingIds)
                ->pluck('id', 'id')
                ->toArray();

            foreach ($portfolioSlugs as $id => $val) {
                $slugs[$id] = (string) $val;
            }
        }

        return $slugs;
    }
}
