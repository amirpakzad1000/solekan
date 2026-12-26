<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Support;

use Illuminate\Support\Facades\URL;

/**
 * Builds SeoMeta from page context and locale using config templates (deterministic, no AI).
 */
class SeoMetaFactory
{
    public function __construct(
        private readonly string $siteName
    ) {
    }

    public static function fromConfig(): self
    {
        return new self((string) config('seo_templates.site_name', config('app.name', 'StudioBarg')));
    }

    /**
     * Article show page.
     */
    public function forArticleShow(
        string $locale,
        string $title,
        string $bodyOrExcerpt,
        ?string $canonicalUrl = null,
        ?string $ogImage = null,
        ?string $customTitle = null,
        ?string $customDescription = null,
        array $hreflangUrls = [],
    ): SeoMeta {
        $templates = config("seo_templates.{$locale}.article_show", config('seo_templates.fa.article_show'));
        $excerpt = SeoMetaHelpers::truncateDescription($customDescription ?? $bodyOrExcerpt);
        if ($excerpt === '') {
            $excerpt = SeoMetaHelpers::truncateDescription(strip_tags($bodyOrExcerpt));
        }
        if ($excerpt === '') {
            $excerpt = $locale === 'en' ? 'Article on ' . $this->siteName : 'مقاله در ' . $this->siteName;
        }
        $titleVal = SeoMetaHelpers::truncateTitle($customTitle ?? $title);
        if ($titleVal === '') {
            $titleVal = $locale === 'en' ? 'Article' : 'مقاله';
        }
        $replacements = [
            'title' => $titleVal,
            'excerpt' => $excerpt,
            'site_name' => $this->siteName,
        ];
        $metaTitle = self::replace($templates['title'] ?? ':title | :site_name', $replacements);
        $metaDesc = $customDescription !== null && $customDescription !== ''
            ? SeoMetaHelpers::truncateDescription($customDescription)
            : $excerpt;
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: $metaDesc !== '' ? $metaDesc : $excerpt,
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc !== '' ? $metaDesc : $excerpt,
            ogUrl: $canonical,
            ogImage: $ogImage,
        );
    }

    /**
     * Article index page.
     */
    public function forArticleIndex(string $locale, ?string $canonicalUrl = null, array $hreflangUrls = []): SeoMeta
    {
        $templates = config("seo_templates.{$locale}.article_index", config('seo_templates.fa.article_index'));
        $replacements = ['site_name' => $this->siteName];
        $metaTitle = self::replace($templates['title'] ?? 'Articles | :site_name', $replacements);
        $metaDesc = self::replace($templates['description'] ?? '', $replacements);
        if ($metaDesc === '') {
            $metaDesc = $locale === 'en'
                ? 'Explore our services.'
                : 'آخرین مقالات و مطالب آموزشی در زمینه املاک و مستغلات.';
        }
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: SeoMetaHelpers::truncateDescription($metaDesc),
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc,
            ogUrl: $canonical,
        );
    }

    /**
     * Article category list page.
     */
    public function forArticleCategory(
        string $locale,
        string $categoryTitle,
        ?string $canonicalUrl = null,
        array $hreflangUrls = [],
    ): SeoMeta {
        $templates = config("seo_templates.{$locale}.article_category", config('seo_templates.fa.article_category'));
        $titleVal = SeoMetaHelpers::truncateTitle($categoryTitle);
        if ($titleVal === '') {
            $titleVal = $locale === 'en' ? 'Articles' : 'مقالات';
        }
        $replacements = ['category_title' => $titleVal, 'site_name' => $this->siteName];
        $metaTitle = self::replace($templates['title'] ?? ':category_title | :site_name', $replacements);
        $metaDesc = self::replace($templates['description'] ?? '', $replacements);
        if ($metaDesc === '') {
            $metaDesc = $locale === 'en' ? 'Articles in category ' . $this->siteName . '.' : 'مقالات دسته‌بندی در ' . $this->siteName . '.';
        }
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: SeoMetaHelpers::truncateDescription($metaDesc),
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc,
            ogUrl: $canonical,
        );
    }

    /**
     * Article tag list page.
     */
    public function forArticleTag(
        string $locale,
        string $tagTitle,
        ?string $canonicalUrl = null,
        array $hreflangUrls = [],
    ): SeoMeta {
        $templates = config("seo_templates.{$locale}.article_tag", config('seo_templates.fa.article_tag'));
        $titleVal = SeoMetaHelpers::truncateTitle($tagTitle);
        if ($titleVal === '') {
            $titleVal = $locale === 'en' ? 'Articles' : 'مقالات';
        }
        $replacements = ['tag_title' => $titleVal, 'site_name' => $this->siteName];
        $metaTitle = self::replace($templates['title'] ?? ':tag_title | :site_name', $replacements);
        $metaDesc = self::replace($templates['description'] ?? '', $replacements);
        if ($metaDesc === '') {
            $metaDesc = $locale === 'en' ? 'Articles with tag ' . $this->siteName . '.' : 'مقالات با برچسب در ' . $this->siteName . '.';
        }
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: SeoMetaHelpers::truncateDescription($metaDesc),
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc,
            ogUrl: $canonical,
        );
    }

    /**
     * Article archive (year / year-month) list page.
     */
    public function forArticleArchive(
        string $locale,
        string $archiveLabel,
        ?string $canonicalUrl = null,
        array $hreflangUrls = [],
    ): SeoMeta {
        $templates = config("seo_templates.{$locale}.article_archive", config('seo_templates.fa.article_archive'));
        $labelVal = SeoMetaHelpers::truncateTitle($archiveLabel);
        if ($labelVal === '') {
            $labelVal = $locale === 'en' ? 'Archive' : 'آرشیو';
        }
        $replacements = ['archive_label' => $labelVal, 'site_name' => $this->siteName];
        $metaTitle = self::replace($templates['title'] ?? ':archive_label | :site_name', $replacements);
        $metaDesc = self::replace($templates['description'] ?? '', $replacements);
        if ($metaDesc === '') {
            $metaDesc = $locale === 'en' ? 'Articles archive ' . $this->siteName . '.' : 'آرشیو مقالات در ' . $this->siteName . '.';
        }
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: SeoMetaHelpers::truncateDescription($metaDesc),
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc,
            ogUrl: $canonical,
        );
    }

    /**
     * Article search results page.
     */
    public function forArticleSearch(
        string $locale,
        string $query,
        ?string $canonicalUrl = null,
        array $hreflangUrls = [],
        string $robots = 'noindex,follow',
    ): SeoMeta {
        $templates = config("seo_templates.{$locale}.article_search", config('seo_templates.fa.article_search'));
        $queryVal = SeoMetaHelpers::truncateTitle($query);
        if ($queryVal === '') {
            $queryVal = $locale === 'en' ? 'Articles' : 'مقالات';
        }
        $replacements = ['query' => $queryVal, 'site_name' => $this->siteName];
        $metaTitle = self::replace($templates['title'] ?? ':query | :site_name', $replacements);
        $metaDesc = self::replace($templates['description'] ?? '', $replacements);
        if ($metaDesc === '') {
            $metaDesc = $locale === 'en' ? 'Search results in articles.' : 'نتایج جستجو در مقالات.';
        }
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: SeoMetaHelpers::truncateDescription($metaDesc),
            canonicalUrl: $canonical,
            robots: $robots,
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc,
            ogUrl: $canonical,
        );
    }

    /**
     * CMS page (Services.index ).
     */
    public function forServiceIndex(string $locale, ?string $canonicalUrl = null, array $hreflangUrls = []): SeoMeta
    {
        $templates = config("seo_templates.{$locale}.services_index", config('seo_templates.fa.services_index'));
        $replacements = ['site_name' => $this->siteName];
        $metaTitle = self::replace($templates['title'] ?? 'Services | :site_name', $replacements);
        $metaDesc = self::replace($templates['description'] ?? '', $replacements);
        if ($metaDesc === '') {
            $metaDesc = $locale === 'en'
                ? 'Explore our services.'
                : 'با خدمات ما آشنا شوید.';
        }
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: SeoMetaHelpers::truncateDescription($metaDesc),
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc,
            ogUrl: $canonical,
        );
    }

    /**
     * CMS page (pages.show / about / contact).
     */
    public function forPageShow(
        string $locale,
        string $title,
        string $bodyHtml,
        ?string $canonicalUrl = null,
        ?string $customTitle = null,
        ?string $customDescription = null,
        array $hreflangUrls = [],
    ): SeoMeta {
        $templates = config("seo_templates.{$locale}.page_show", config('seo_templates.fa.page_show'));
        $excerpt = SeoMetaHelpers::truncateDescription($customDescription ?? strip_tags($bodyHtml));
        if ($excerpt === '') {
            $excerpt = SeoMetaHelpers::truncateDescription(strip_tags($bodyHtml));
        }
        if ($excerpt === '') {
            $excerpt = $locale === 'en' ? 'Page on ' . $this->siteName : 'صفحه در ' . $this->siteName;
        }
        $titleVal = SeoMetaHelpers::truncateTitle($customTitle ?? $title);
        if ($titleVal === '') {
            $titleVal = $locale === 'en' ? 'Page' : 'صفحه';
        }
        $replacements = [
            'title' => $titleVal,
            'excerpt' => $excerpt,
            'site_name' => $this->siteName,
        ];
        $metaTitle = self::replace($templates['title'] ?? ':title | :site_name', $replacements);
        $metaDesc = $customDescription !== null && $customDescription !== ''
            ? SeoMetaHelpers::truncateDescription($customDescription)
            : $excerpt;
        $canonical = $canonicalUrl ?? URL::current();
        return new SeoMeta(
            title: SeoMetaHelpers::truncateTitle($metaTitle),
            description: $metaDesc !== '' ? $metaDesc : $excerpt,
            canonicalUrl: $canonical,
            robots: 'index,follow',
            hreflangAlternates: $this->normalizeHreflang($hreflangUrls),
            ogTitle: $metaTitle,
            ogDescription: $metaDesc !== '' ? $metaDesc : $excerpt,
            ogUrl: $canonical,
        );
    }

    private static function replace(string $template, array $replacements): string
    {
        return SeoMetaHelpers::replacePlaceholders($template, $replacements);
    }

    /**
     * @param array<string, string> $urls e.g. ['fa' => 'https://...', 'en' => 'https://...', 'x-default' => '...']
     * @return array<int, array{lang: string, url: string}>
     */
    private function normalizeHreflang(array $urls): array
    {
        $out = [];
        foreach ($urls as $lang => $url) {
            if ($url !== '' && $url !== null) {
                $out[] = ['lang' => $lang, 'url' => $url];
            }
        }
        return $out;
    }
}
