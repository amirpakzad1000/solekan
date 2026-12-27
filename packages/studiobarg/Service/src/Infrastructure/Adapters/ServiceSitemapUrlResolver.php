<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Adapters;

use Illuminate\Support\Facades\DB;
use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;

final class ServiceSitemapUrlResolver implements SitemapUrlResolverInterface
{
    public function resolveUrl(string $slug, string $locale): string
    {
        $cleanSlug = ltrim($slug, '/');

        // Strip any redundant leading prefix if already stored in slug
        if (str_starts_with($cleanSlug, "{$locale}/services/")) {
            $cleanSlug = substr($cleanSlug, strlen("{$locale}/services/"));
        } elseif (str_starts_with($cleanSlug, 'services/')) {
            $cleanSlug = substr($cleanSlug, strlen('services/'));
        }

        return "/{$locale}/services/{$cleanSlug}";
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
            ->where('model_type', 'service')
            ->where('locale', $locale)
            ->where('status', 'active')
            ->pluck('slug', 'model_id')
            ->toArray();

        // Check if any missing, fallback to service_translations
        $missingIds = array_diff($modelIds, array_keys($slugs));
        if (!empty($missingIds)) {
            $translationSlugs = DB::table('service_translations')
                ->whereIn('service_id', $missingIds)
                ->where('locale', $locale)
                ->whereNotNull('slug')
                ->pluck('slug', 'service_id')
                ->toArray();

            foreach ($translationSlugs as $id => $val) {
                $slugs[$id] = (string) $val;
            }
        }

        return $slugs;
    }
}
