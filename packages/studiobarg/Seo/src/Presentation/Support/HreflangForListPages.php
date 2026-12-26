<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Support;

/**
 * Builds hreflang alternates for front list/fixed pages (fa, en, x-default).
 * No DB access; uses route names and params only.
 *
 * Use for: article index/category/archive/search, property category/tag, CMS about/contact/show.
 * Article show keeps view-level hreflang (controller-passed slugs); do not duplicate.
 *
 * @see SeoMetaHelpers::buildHreflangUrls
 */
class HreflangForListPages
{
    /**
     * Build hreflang URL map for a list or fixed route.
     *
     * @param string $routeName Route name (e.g. 'articles.index', 'pages.about', 'properties.category')
     * @param array<string, mixed> $params Base params (e.g. ['locale' => $locale] or ['locale' => $locale, 'slug' => $slug])
     * @param array<string, string|null>|null $slugPerLocale Optional ['fa' => slug, 'en' => slug]; null = use same slug from params or omit
     * @return array<string, string> ['fa' => url, 'en' => url, 'x-default' => url] for passing to SeoMetaFactory
     */
    public static function build(string $routeName, array $params, ?array $slugPerLocale = null): array
    {
        return SeoMetaHelpers::buildHreflangUrls($routeName, $params, $slugPerLocale);
    }

    /**
     * Return normalized hreflang alternates for view: [{lang:'fa', url:'...'}, ...].
     * Use when you need the array form directly (e.g. for view merge).
     *
     * @param string $routeName Route name
     * @param array<string, mixed> $params Base params
     * @param array<string, string|null>|null $slugPerLocale Optional slug per locale
     * @return array<int, array{lang: string, url: string}>
     */
    public static function buildAlternates(string $routeName, array $params, ?array $slugPerLocale = null): array
    {
        $urls = self::build($routeName, $params, $slugPerLocale);
        $out = [];
        foreach ($urls as $lang => $url) {
            if ($url !== '' && $url !== null) {
                $out[] = ['lang' => $lang, 'url' => $url];
            }
        }
        return $out;
    }
}
