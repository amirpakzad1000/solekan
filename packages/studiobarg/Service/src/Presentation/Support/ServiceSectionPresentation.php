<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Support;

/**
 * Supported presentation options for existing service_sections/settings.
 * Never use user-provided type/layout as a Blade path or CSS class.
 */
final class ServiceSectionPresentation
{
    public const TYPES = [
        'text' => 'متنی / متن و تصویر',
        'image' => 'تصویری (گالری)',
        'video' => 'ویدئویی',
        'features' => 'ویژگی‌ها / مراحل اجرا',
        'faq' => 'سوالات متداول (FAQ)',
        'cta' => 'دعوت به اقدام (CTA)',
        'pricing' => 'جایگاه نمایش پلن‌های خدمات',
        'portfolio' => 'نمونه‌کارهای مرتبط',
        'statistics' => 'آمار و شاخص‌های واقعی',
        'plan_comparison' => 'مقایسه امکانات پلن‌ها',
        'related_services' => 'خدمات مرتبط',
        'related_articles' => 'مقالات مرتبط با خدمت',
        'comments' => 'نظرات کاربران',
        'team' => 'متخصصان این خدمت',
        'testimonials' => 'رضایت مشتریان (ثبت دستی)',
    ];

    public const STATISTIC_SOURCES = [
        'manual' => 'ورودی دستی',
        'active_plans' => 'تعداد پلن‌های فعال و ترجمه‌شده',
        'related_portfolios' => 'تعداد نمونه‌کارهای قابل نمایش همین خدمت',
    ];

    public const TEXT_LAYOUTS = [
        'stacked' => 'متن، سپس تصویر',
        'image_start' => 'تصویر در ابتدای سطر',
        'image_end' => 'تصویر در انتهای سطر',
    ];

    public const FEATURE_LAYOUTS = [
        'grid' => 'شبکه ویژگی‌ها (دو ستون)',
        'steps' => 'مراحل شماره‌دار',
    ];

    private const LEGACY_TYPES = [
        'hero' => 'text',
        'text_image' => 'text',
        'features_grid' => 'features',
        'process_steps' => 'features',
        'accordion' => 'faq',
        'custom_html' => 'text',
    ];

    public static function type(?string $type): string
    {
        return isset(self::TYPES[$type ?? '']) ? $type : (self::LEGACY_TYPES[$type ?? ''] ?? 'text');
    }

    public static function textLayout(array $settings, ?string $type = null): string
    {
        $layout = $settings['text_layout'] ?? ($type === 'text_image' ? 'image_end' : 'stacked');
        return is_string($layout) && isset(self::TEXT_LAYOUTS[$layout]) ? $layout : 'stacked';
    }

    public static function featureLayout(array $settings, ?string $type = null): string
    {
        $layout = $settings['feature_layout'] ?? ($type === 'process_steps' ? 'steps' : 'grid');
        return is_string($layout) && isset(self::FEATURE_LAYOUTS[$layout]) ? $layout : 'grid';
    }

    /** Localized keys win; untagged historical admin content is treated as Persian. */
    public static function localized(array $item, string $locale, string ...$keys): string
    {
        $translation = $item[$locale] ?? null;
        if (is_array($translation)) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $translation)) return self::text($translation[$key]);
            }
        }
        foreach ($keys as $key) {
            if (array_key_exists($key . '_' . $locale, $item)) return self::text($item[$key . '_' . $locale]);
        }
        if ($locale === 'fa') {
            foreach ($keys as $key) {
                if (array_key_exists($key, $item)) return self::text($item[$key]);
            }
        }
        return '';
    }

    public static function portfolioLimit(array $settings): int
    {
        $limit = filter_var($settings['portfolio_limit'] ?? 3, FILTER_VALIDATE_INT);
        return $limit === false ? 3 : max(1, min(9, $limit));
    }

    /** Choose one placement, deterministically, in the current locale. No database access. */
    public static function firstActiveSection(iterable $sections, string $type, string $locale): ?object
    {
        $first = null;
        foreach ($sections as $section) {
            if (!$section->is_active || self::type($section->type) !== $type
                || trim((string) $section->translations->firstWhere('locale', $locale)?->title) === '') {
                continue;
            }

            if ($first === null || [(int) $section->order, (string) $section->id] < [(int) $first->order, (string) $first->id]) {
                $first = $section;
            }
        }
        return $first;
    }

    public static function statisticSource(array $item): ?string
    {
        $source = $item['source'] ?? 'manual';
        return is_string($source) && isset(self::STATISTIC_SOURCES[$source]) ? $source : null;
    }

    /** Request expensive counts only for a visible, configured statistic. */
    public static function usesStatisticSource(iterable $sections, string $source, string $locale): bool
    {
        foreach ($sections as $section) {
            if (!$section->is_active || self::type($section->type) !== 'statistics'
                || trim((string) $section->translations->firstWhere('locale', $locale)?->title) === '') continue;
            $items = is_array($section->settings) ? ($section->settings['statistics'] ?? []) : [];
            foreach (is_array($items) ? array_slice($items, 0, 8) : [] as $item) {
                if (is_array($item) && self::statisticSource($item) === $source
                    && self::localized($item, $locale, 'label') !== '') return true;
            }
        }
        return false;
    }

    public static function relatedArticlesLimit(array $settings): int
    {
        $limit = filter_var($settings['related_articles_limit'] ?? 3, FILTER_VALIDATE_INT);
        return $limit === false ? 3 : max(1, min(6, $limit));
    }

    public static function relatedServicesLimit(array $settings): int
    {
        $limit = filter_var($settings['related_services_limit'] ?? 3, FILTER_VALIDATE_INT);
        return $limit === false ? 3 : max(1, min(6, $limit));
    }

    /** @return list<string> */
    public static function relatedServiceIds(array $settings): array
    {
        $ids = $settings['related_service_ids'] ?? [];
        return is_array($ids)
            ? array_values(array_unique(array_filter(array_slice($ids, 0, 6), static fn ($id) => is_string($id) && $id !== '')))
            : [];
    }

    /** @return list<string> */
    public static function teamMemberIds(array $settings): array
    {
        $ids = $settings['team_member_ids'] ?? [];
        return is_array($ids)
            ? array_values(array_unique(array_filter(array_slice($ids, 0, 8), static fn ($id) => is_string($id) && trim($id) !== '' && mb_strlen($id) <= 64)))
            : [];
    }

    /** @return list<array{name:string,position:string,quote:string,rating:?int,source_url:?string}> */
    public static function testimonials(array $settings, string $locale): array
    {
        $items = $settings['testimonials'] ?? [];
        $result = [];
        foreach (is_array($items) ? array_slice($items, 0, 8) : [] as $item) {
            if (!is_array($item) || !in_array($item['is_approved'] ?? false, [true, 1, '1'], true)) continue;
            $name = self::localized($item, $locale, 'name');
            $quote = self::localized($item, $locale, 'quote');
            if ($name === '' || $quote === '') continue;
            $rating = filter_var($item['rating'] ?? null, FILTER_VALIDATE_INT);
            $source = self::text($item['source_url'] ?? '');
            $result[] = [
                'name' => $name,
                'position' => self::localized($item, $locale, 'position'),
                'quote' => $quote,
                'rating' => $rating !== false && $rating >= 1 && $rating <= 5 ? $rating : null,
                'source_url' => filter_var($source, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($source, PHP_URL_SCHEME)), ['http', 'https'], true) ? $source : null,
            ];
        }
        return $result;
    }

    /** @return list<array{value:string,label:string,description:string}> */
    public static function statistics(array $settings, string $locale, array $counts = []): array
    {
        $items = $settings['statistics'] ?? [];
        $result = [];
        foreach (is_array($items) ? array_slice($items, 0, 8) : [] as $item) {
            if (!is_array($item)) continue;
            $source = self::statisticSource($item);
            if ($source === null) continue;
            if ($source === 'manual') {
                $value = self::localized($item, $locale, 'value');
            } else {
                // Missing / unavailable integrations are not represented as a misleading zero.
                $count = $counts[$source] ?? null;
                if (!is_int($count) || $count < 0) continue;
                $value = (string) $count;
            }
            $label = self::localized($item, $locale, 'label');
            if ($value === '' || $label === '') continue;
            $result[] = ['value' => $value, 'label' => $label, 'description' => self::localized($item, $locale, 'description')];
        }
        return $result;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
