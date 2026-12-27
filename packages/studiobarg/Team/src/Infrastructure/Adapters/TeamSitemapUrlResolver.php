<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;

final class TeamSitemapUrlResolver implements SitemapUrlResolverInterface
{
    public function resolveUrl(string $slug, string $locale): string
    {
        $cleanSlug = ltrim($slug, '/');

        if (str_starts_with($cleanSlug, "{$locale}/team/")) {
            $cleanSlug = substr($cleanSlug, strlen("{$locale}/team/"));
        } elseif (str_starts_with($cleanSlug, 'team/')) {
            $cleanSlug = substr($cleanSlug, strlen('team/'));
        }

        return "/{$locale}/team/{$cleanSlug}";
    }

    /**
     * @param array<string> $modelIds
     * @return array<string, string>
     */
    public function batchResolveSlugs(array $modelIds, string $locale): array
    {
        if ($modelIds === [] || ! Schema::hasTable('slugs')) {
            return [];
        }

        $slugs = DB::table('slugs')
            ->whereIn('model_id', $modelIds)
            ->where('model_type', 'team')
            ->where('locale', $locale)
            ->where('status', 'active')
            ->pluck('slug', 'model_id')
            ->toArray();

        $normalized = [];
        foreach ($slugs as $id => $value) {
            $parts = array_values(array_filter(explode('/', trim((string) $value, '/'))));
            $normalized[(string) $id] = (string) (end($parts) ?: $value);
        }

        return $normalized;
    }
}
