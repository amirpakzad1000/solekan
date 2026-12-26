<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Service responsible for generating, sanitizing, and ensuring uniqueness of slugs
 * across multiple locales (Persian, English, etc.) without hardcoding language limitations.
 */
class SlugGeneratorService
{
    /**
     * Generate or sanitize a slug for a given locale.
     *
     * @param string|null $slug Existing or user-provided slug
     * @param string|null $title Fallback source text to generate from
     * @param string $locale Locale code (e.g., 'fa', 'en')
     * @return string Clean URL-ready slug
     */
    public function generate(?string $slug, ?string $title = null, string $locale = 'fa'): string
    {
        $raw = trim((string) ($slug ?: $title ?: ''));
        if ($raw === '') {
            return '';
        }

        // If user provided a custom slug, clean it; otherwise generate from title
        if (!empty($slug)) {
            return $this->clean($slug, $locale);
        }

        return $this->slugify($raw, $locale);
    }

    /**
     * Convert arbitrary string into a URL-friendly slug based on locale rules.
     */
    public function slugify(string $text, string $locale = 'fa'): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        // Persian / Arabic script: preserve UTF-8 word characters with hyphen separator
        if ($locale === 'fa' || $this->containsPersianOrArabic($text)) {
            // Remove zero-width non-joiners & control characters
            $text = preg_replace('/[\x{200C}\x{200B}\x{200E}\x{200F}]/u', '', $text) ?? $text;
            $slug = Str::slug($text, '-', null);
        } else {
            // Latin / standard: default transliteration & hyphenation
            $slug = Str::slug($text, '-');
        }

        return $this->clean($slug, $locale);
    }

    /**
     * Clean prefixes, dates, and illegal characters from a slug string.
     */
    public function clean(?string $slug, string $locale = 'fa'): string
    {
        if ($slug === null || trim($slug) === '') {
            return '';
        }

        $cleaned = trim($slug, '/');

        // Iteratively strip route/locale prefixes (e.g., "fa/articles/", "en/articles/", "articles/")
        $prefixes = [
            $locale . '/articles/',
            'articles/',
            'fa/articles/',
            'en/articles/',
        ];

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($prefixes as $prefix) {
                if (str_starts_with($cleaned, $prefix)) {
                    $cleaned = substr($cleaned, strlen($prefix));
                    $changed = true;
                }
            }
        }

        // Strip leading date patterns: YYYY/MM/ or YYYY/
        $cleaned = preg_replace('#^\d{4}/\d{1,2}/#', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('#^\d{4}/#', '', $cleaned) ?? $cleaned;

        // Clean extra consecutive hyphens and trim
        $cleaned = preg_replace('/-+/', '-', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned, '-/');

        return $cleaned;
    }

    /**
     * Ensure slug is unique in the central `slugs` table for the given model & locale.
     */
    public function makeUnique(
        string $slug,
        string $locale,
        ?string $excludeModelId = null,
        string $modelType = 'article'
    ): string {
        if ($slug === '' || !Schema::hasTable('slugs')) {
            return $slug;
        }

        $types = array_unique(['article', 'Article', $modelType]);
        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $locale, $types, $excludeModelId)) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug already exists for another model.
     */
    private function slugExists(string $slug, string $locale, array $types, ?string $excludeModelId = null): bool
    {
        $query = DB::table('slugs')
            ->whereIn('model_type', $types)
            ->where('locale', $locale)
            ->where('slug', $slug);

        if (!empty($excludeModelId)) {
            $query->where('model_id', '!=', $excludeModelId);
        }

        return $query->exists();
    }

    /**
     * Check if a text contains Persian or Arabic characters.
     */
    private function containsPersianOrArabic(string $text): bool
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $text);
    }
}
