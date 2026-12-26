<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

/**
 * Read-model DTO for the home page "Latest Blog & News" section.
 * Contains only the fields needed for display; no domain logic.
 */
final class HomeLatestArticleDTO
{
    public function __construct(
        public readonly string $title,
        public readonly string $slug,
        public readonly string $shortDescription,
        /** English format e.g. "12 May 2024" */
        public readonly string $publishedAtLabel,
        /** Jalali format e.g. "1403/02/23" when locale is fa */
        public readonly string $publishedAtJalali,
        public readonly ?string $categoryName,
        public readonly ?string $categoryRouteParam,
        public readonly ?string $authorName,
        /** URL path for thumbnail/banner (storage/... or asset path) */
        public readonly string $imageUrl,
        /** Alt text for image (fallback to title) */
        public readonly string $imageAlt,
    ) {
    }

    public function url(?string $locale = null): ?string
    {
        if ($this->slug === '') {
            return null;
        }

        $locale = $locale ?? (app()->getLocale() ?: 'fa');
        $articleParam = ArticleModel::toRouteSlug($this->slug, $locale) ?? $this->slug;

        try {
            if (!Route::has('articles.show')) {
                return null;
            }

            return route('articles.show', ['locale' => $locale, 'article' => $articleParam]);
        } catch (\Throwable) {
            return null;
        }
    }

    public function __get(string $name): mixed
    {
        if ($name === 'url' || $name === 'link') {
            return $this->url();
        }
        return null;
    }

    public function getUrlAttribute(): ?string
    {
        return $this->url();
    }
}
