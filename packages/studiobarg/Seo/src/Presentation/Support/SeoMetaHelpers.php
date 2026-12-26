<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Support;

use Illuminate\Support\Facades\Route;

class SeoMetaHelpers
{
    public const TITLE_MAX_LENGTH = 60;
    public const DESCRIPTION_MAX_LENGTH = 160;

    public static function truncateTitle(string $value, int $max = self::TITLE_MAX_LENGTH): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (mb_strlen($value) <= $max) {
            return $value;
        }
        return mb_substr($value, 0, $max - 3) . '...';
    }

    public static function truncateDescription(string $value, int $max = self::DESCRIPTION_MAX_LENGTH): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $value = strip_tags($value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;
        $value = trim($value);
        if ($value === '' || mb_strlen($value) <= $max) {
            return $value;
        }
        return mb_substr($value, 0, $max - 3) . '...';
    }

    public static function formatTransactionLabel(string $locale, string $transactionType): string
    {
        if ($transactionType === 'sale') {
            return $locale === 'en' ? 'Sale' : 'فروش';
        }
        return $locale === 'en' ? 'Rent' : 'اجاره';
    }

    /**
     * @param array<int, string> $list
     * @return array<int, string>
     */
    public static function featuresShort(array $list, int $max = 3): array
    {
        return array_slice(array_values($list), 0, $max);
    }

    public static function replacePlaceholders(string $template, array $replacements): string
    {
        foreach ($replacements as $key => $value) {
            $template = str_replace(':' . $key, (string) $value, $template);
        }
        return $template;
    }

    /**
     * Build hreflang URLs for locale-prefixed front routes (fa, en, x-default).
     * Swaps locale in base params; optionally overrides slug per locale when translation exists.
     *
     * @param array<string, mixed> $baseParams Route params (e.g. ['locale' => $locale] or ['locale' => $locale, 'slug' => $slug])
     * @param array<string, string|null>|null $slugPerLocale Optional ['fa' => slug, 'en' => slug]; null = use same slug from baseParams (or no slug)
     * @return array<string, string> ['fa' => url, 'en' => url, 'x-default' => url]
     */
    public static function buildHreflangUrls(string $routeName, array $baseParams, ?array $slugPerLocale = null): array
    {
        if (! Route::has($routeName)) {
            return [];
        }
        $supported = (array) config('locale.supported', ['fa', 'en']);
        $urls = [];
        foreach ($supported as $loc) {
            $params = array_merge($baseParams, ['locale' => $loc]);
            if ($slugPerLocale !== null && isset($slugPerLocale[$loc]) && $slugPerLocale[$loc] !== null && $slugPerLocale[$loc] !== '') {
                $params['slug'] = $slugPerLocale[$loc];
            }
            $urls[$loc] = route($routeName, $params);
        }
        $urls['x-default'] = $urls['fa'] ?? $urls['en'] ?? '';

        return $urls;
    }
}
