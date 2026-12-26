<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * ArticleSlugService
 *
 * Dedicated SRP Service for generating, cleaning, and synchronizing localized
 * article slugs into the central `slugs` table with zero prefixes or dates.
 */
class ArticleSlugService
{
    /**
     * Convert title into a URL-safe, clean slug based on locale.
     *
     * @param string $title Raw source title
     * @param string $locale Language code (e.g. 'fa', 'en')
     * @return string Clean URL-ready slug
     */
    public function generate(string $title, string $locale = 'fa'): string
    {
        $text = trim($title);
        if ($text === '') {
            return '';
        }

        // 1. Remove zero-width non-joiners & control characters
        $text = preg_replace('/[\x{200C}\x{200B}\x{200E}\x{200F}\x{FEFF}]/u', ' ', $text) ?? $text;

        // 2. Persian / Arabic script handling: preserve UTF-8 word characters with hyphen separator
        if ($locale === 'fa' || $this->containsPersianOrArabic($text)) {
            $slug = Str::slug($text, '-', null);
        } else {
            // Latin / Standard handling
            $slug = Str::slug($text, '-');
        }

        return $this->clean($slug, $locale);
    }

    /**
     * Strip any unwanted route prefixes, date fragments, or consecutive hyphens.
     *
     * @param string|null $slug Raw or user-provided slug
     * @param string $locale Language code
     * @return string Normalized leaf slug
     */
    public function clean(?string $slug, string $locale = 'fa'): string
    {
        if ($slug === null || trim($slug) === '') {
            return '';
        }

        $cleaned = trim($slug, '/');

        // Iteratively strip route/locale prefixes (e.g., "fa/articles/", "en/articles/", "articles/", "portfolios/")
        $prefixes = [
            $locale . '/articles/',
            'articles/',
            'fa/articles/',
            'en/articles/',
            $locale . '/portfolios/',
            'portfolios/',
            'portfolio/',
            'fa/portfolios/',
            'en/portfolios/',
            $locale . '/services/',
            'services/',
            'service/',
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

        return trim($cleaned, '-/');
    }

    /**
     * Synchronize localized translation slugs into the central `slugs` table.
     *
     * @param string $articleId Article UUID
     * @param array<string, array{title?: string|null, slug?: string|null}> $translations Array of locale => fields
     * @param string $morphClass Morph class or model alias (defaults to 'article')
     */
    public function syncSlugs(string $articleId, array $translations, string $morphClass = 'article'): void
    {
        if (!Schema::hasTable('slugs') || empty($translations)) {
            return;
        }

        $types = array_unique([$morphClass, strtolower($morphClass), ucfirst($morphClass)]);
        $now   = now();

        foreach ($translations as $locale => $fields) {
            if (!is_array($fields)) {
                continue;
            }

            $locale = (string) $locale;
            $title  = isset($fields['title']) ? trim((string) $fields['title']) : '';
            $slug   = isset($fields['slug'])  ? trim((string) $fields['slug'])  : '';

            // If slug is provided, clean it; otherwise generate from title
            $targetSlug = $slug !== ''
                ? $this->clean($slug, $locale)
                : $this->generate($title, $locale);

            if ($targetSlug === '') {
                continue;
            }

            // Ensure uniqueness in the central routing table
            $uniqueSlug = $this->makeUnique($targetSlug, $locale, $articleId, $morphClass);

            // Clean updateOrInsert using UUID on insert
            $existing = DB::table('slugs')
                ->whereIn('model_type', $types)
                ->where('model_id', $articleId)
                ->where('locale', $locale)
                ->first();

            if ($existing) {
                DB::table('slugs')
                    ->where('id', $existing->id)
                    ->update([
                        'slug'       => $uniqueSlug,
                        'status'     => 'active',
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('slugs')->insert([
                    'id'         => (string) Str::uuid(),
                    'model_type' => $morphClass,
                    'model_id'   => $articleId,
                    'locale'     => $locale,
                    'slug'       => $uniqueSlug,
                    'status'     => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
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

        $types        = array_unique([$modelType, strtolower($modelType), ucfirst($modelType)]);
        $originalSlug = $slug;
        $counter      = 1;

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
