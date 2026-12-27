<?php


declare(strict_types=1);

namespace Studiobarg\Service\Application\Services;

use Studiobarg\Service\Application\DTO\ServiceDTO;

/**
 * @deprecated SEO payload generation is now handled by the SEO module's listeners
 *             (HandleServiceCreatedSeo, HandleServiceUpdatedSeo) via Integration Events.
 *             This class is no longer needed.
 */
final class ServiceSeoPayloadFactory
{
    /**
     * Returns null when SEO should not be persisted (e.g. draft with no SEO inputs).
     *
     * @deprecated Use the SEO module's event-driven listeners instead.
     */
    public static function buildIfNeeded(array $data, ServiceDTO $service): ?array
    {
        // بررسی وضعیت سرویس (مثلا فعال/غیرفعال یا پیش‌نویس/منتشر شده)
        $status = (string)($data['status'] ?? $service->status ?? 'draft');
        $isPublished = $status === 'published' || $status === 'active';

        // بررسی اینکه آیا کاربر اصلاً فیلد سئویی را پر کرده است یا خیر
        $hasAnySeoInput =
            !empty(trim((string)($data['seo_meta_title'] ?? ''))) ||
            !empty(trim((string)($data['seo_meta_description'] ?? ''))) ||
            !empty(trim((string)($data['seo_slug'] ?? ''))) ||
            !empty(trim((string)($data['seo_robots'] ?? ''))) ||
            !empty(trim((string)($data['seo_canonical_url'] ?? '')));

        if (!$isPublished && !$hasAnySeoInput) {
            return null;
        }

        $title = trim((string)($service->title ?? ($data['title'] ?? '')));
        $slug = trim((string)($service->slug ?? ($data['slug'] ?? '')));

        // تنظیم Meta Title
        $metaTitle = trim((string)($data['seo_meta_title'] ?? ''));
        if ($metaTitle === '') {
            $metaTitle = mb_substr($title, 0, 60);
        } else {
            $metaTitle = mb_substr($metaTitle, 0, 60);
        }

        // تنظیم Meta Description با استفاده از Fallback
        $metaDescription = trim((string)($data['seo_meta_description'] ?? ''));
        if ($metaDescription === '') {
            $metaDescription = self::extractDescriptionFallback($data, $service);
        }
        $metaDescription = mb_substr($metaDescription, 0, 160);

        // تنظیم تگ Robots
        $robots = trim((string)($data['seo_robots'] ?? ''));
        if ($robots === '') {
            $robots = 'index,follow';
        }

        // تنظیم Slug سئو (به صورت پیش‌فرض همان اسلاگ خود سرویس است)
        $seoSlug = trim((string)($data['seo_slug'] ?? ''));
        if ($seoSlug === '') {
            $seoSlug = $slug;
        }

        // تنظیم Canonical URL
        $canonical = trim((string)($data['seo_canonical_url'] ?? ''));
        if ($canonical === '') {
            $canonical = null;
        }

        return array_filter([
            'slug' => $seoSlug,
            'meta_title' => $metaTitle !== '' ? $metaTitle : null,
            'meta_description' => $metaDescription !== '' ? $metaDescription : null,
            'robots' => $robots,
            'canonical' => $canonical,
            'schema_type' => 'service', // نوع اسکیما برای سرویس
            'is_active' => true,
        ], static fn($v) => $v !== null);
    }

    private static function extractDescriptionFallback(array $data, ServiceDTO $service): string
    {
        // فیلدهایی که ممکن است در سرویس شما وجود داشته باشد
        $candidates = [
            (string)($data['short_description'] ?? ''),
            (string)($service->short_description ?? ''),
            (string)($data['description'] ?? ''),
            (string)($service->description ?? ''),
            (string)($data['body'] ?? ''),
            (string)($service->body ?? ''),
        ];

        foreach ($candidates as $value) {
            $value = trim(self::cleanText($value));
            if ($value !== '') {
                return mb_substr($value, 0, 160);
            }
        }

        $title = trim((string)($service->title ?? ($data['title'] ?? '')));
        if ($title !== '') {
            return mb_substr("خدمات: {$title}", 0, 160);
        }

        return 'مشاهده خدمات';
    }

    private static function cleanText(string $html): string
    {
        $text = strip_tags($html);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }
}
