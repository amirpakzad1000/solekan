<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

use Studiobarg\Article\Domain\Entities\Article;
use Carbon\Carbon;

class ArticleDTO
{
    public function __construct(
        // --- Domain / identity fields ---
        public readonly string  $id,
        public readonly ?string $authorId,
        public readonly string  $status,
        public readonly ?string $publishedAt,
        public readonly array   $categories,
        public readonly array   $tags,
        public readonly ?string $categoryId,
        public readonly int     $readingTime,
        public readonly int     $views,
        public readonly string  $createdAt,
        public readonly string  $updatedAt,
        public readonly mixed   $category = null,
        public readonly mixed   $author = null,

        // --- Locale-resolved presentation fields ---
        // Populated from the entity's translation for the current / requested locale.
        // Nullable so ArticleDTO can still be constructed in non-front contexts (admin, API)
        // without requiring a translation to be present.
        public readonly ?string $slug             = null,
        public readonly ?string $title            = null,
        public readonly ?string $body             = null,
        public readonly array|string|null $bodyDelta = null,
        public readonly ?string $shortDescription = null,
        public readonly ?string $excerpt          = null,
        public readonly ?string $metaDescription  = null,
        public readonly ?string $thumbnail        = null,
        public readonly ?string $banner           = null,
    ) {}
/*
* @param  Article       $article   Domain entity — must have translations eager-loaded.
* @param  mixed|null    $category  Eloquent category model (optional, for list views).
* @param  mixed|null    $author    Eloquent author model (optional, for list views).
* @param  string|null   $locale    Locale to resolve translation fields. Defaults to app()->getLocale().
* @param  string|null   $slug      مقدار اسلاگ که از جدول slugs واکشی و به DTO پاس داده می‌شود.
*/
    public static function fromEntity(
        Article $article,
        mixed $category = null,
        mixed $author = null,
        ?string $locale = null,
        ?string $slug = null, // این پارامتر اضافه شد
    ): self {
        $locale = $locale ?? (app()->getLocale() ?: 'fa');

        // Try requested locale first, then fall back to 'fa' (default content locale).
        $translation = $article->getTranslation($locale)
            ?? $article->getTranslation('fa')
            ?? self::firstAvailableTranslation($article);

        return new self(
            id:               (string) $article->getId(),
            authorId:         $article->getAuthorId(),
            status:           $article->getStatus()->getValue(),
            publishedAt:      $article->getPublishedAt()?->format('Y-m-d H:i:s'),
            categories:       $article->getCategories() ?? [],
            tags:             $article->getTags() ?? [],
            categoryId:       $article->getCategoryId(),
            readingTime:      $article->getReadingTime(),
            views:            $article->getViews(),
            createdAt:        $article->getCreatedAt()->format('Y-m-d H:i:s'),
            updatedAt:        $article->getUpdatedAt()->format('Y-m-d H:i:s'),
            category:         $category,
            author:           $author,

            // --- تغییر کلیدی اینجاست ---
            slug:             $slug, // به جای خواندن از translation، از پارامتر ورودی می‌گیرد

            title:            $translation?->title ?? null,
            body:             $translation?->bodyHtml ?? null,
            bodyDelta:        $translation?->bodyDelta ?? null,
            shortDescription: $translation?->shortDescription ?? null,
            excerpt:          $translation?->excerpt ?? null,
            metaDescription:  null, // populated by detail queries via SEO module
            thumbnail:        null, // resolved via MediaLibrary; not stored on entity
            banner:           null,
        );
    }
    /**
     * Return the first available translation regardless of locale
     * (last-resort fallback so we never return an empty DTO).
     */
    private static function firstAvailableTranslation(Article $article): mixed
    {
        $translations = $article->getTranslations();
        return !empty($translations) ? reset($translations) : null;
    }

    /**
     * Create an ArticleDTO directly from an Eloquent ArticleModel or compatible model.
     */
    public static function fromModel(mixed $model, ?string $locale = null): self
    {
        $locale = $locale ?? (app()->getLocale() ?: 'fa');
        $translation = null;
        if (isset($model->translations) && method_exists($model->translations, 'firstWhere')) {
            $translation = $model->translations->firstWhere('locale', $locale)
                ?? $model->translations->first();
        } elseif (isset($model->translations) && is_iterable($model->translations)) {
            foreach ($model->translations as $t) {
                if (($t->locale ?? null) === $locale) {
                    $translation = $t;
                    break;
                }
            }
            if ($translation === null) {
                foreach ($model->translations as $t) {
                    $translation = $t;
                    break;
                }
            }
        }

        $thumbnailUrl = function_exists('media_public_url_for_model') ? media_public_url_for_model($model, ['thumbnail', 'banner'], 'list') : null;
        $bannerUrl = function_exists('media_public_url_for_model') ? media_public_url_for_model($model, ['banner', 'thumbnail'], 'public') : null;

        $slug = is_object($model) && method_exists($model, 'getAttribute') ? $model->getAttribute('current_slug') : ($model->current_slug ?? null);
        if (empty($slug) && $translation !== null) {
            $slug = $translation->slug ?? null;
        }
        if (empty($slug) && is_object($model) && method_exists($model, 'getSlugForLocale')) {
            $slug = $model->getSlugForLocale($locale);
        }
        if (is_string($slug) && $slug !== '' && class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleModel::class)) {
            $slug = \Studiobarg\Article\Infrastructure\Models\ArticleModel::toRouteSlug($slug, $locale) ?? $slug;
        }

        $publishedAt = $model->published_at ?? null;
        $publishedAtStr = $publishedAt instanceof \Carbon\Carbon ? $publishedAt->format('Y-m-d H:i:s') : (is_string($publishedAt) ? $publishedAt : null);

        $createdAt = $model->created_at ?? null;
        $createdAtStr = $createdAt instanceof \Carbon\Carbon ? $createdAt->format('Y-m-d H:i:s') : (is_string($createdAt) ? $createdAt : '');

        $updatedAt = $model->updated_at ?? null;
        $updatedAtStr = $updatedAt instanceof \Carbon\Carbon ? $updatedAt->format('Y-m-d H:i:s') : (is_string($updatedAt) ? $updatedAt : '');

        $tags = [];
        if (isset($model->tags)) {
            if (is_array($model->tags)) {
                $tags = $model->tags;
            } elseif (is_object($model->tags) && method_exists($model->tags, 'pluck')) {
                $tags = $model->tags->pluck('id')->all();
            }
        }

        return new self(
            id:               (string) ($model->id ?? ''),
            authorId:         isset($model->author_id) && $model->author_id !== null ? (string) $model->author_id : null,
            status:           (string) ($model->status ?? 'published'),
            publishedAt:      $publishedAtStr,
            categories:       [],
            tags:             $tags,
            categoryId:       isset($model->category_id) && $model->category_id !== null ? (string) $model->category_id : null,
            readingTime:      (int) ($model->reading_time ?? 0),
            views:            (int) ($model->views ?? 0),
            createdAt:        $createdAtStr,
            updatedAt:        $updatedAtStr,
            category:         $model->category ?? null,
            author:           $model->author ?? null,
            slug:             $slug,
            title:            $translation?->title ?? null,
            body:             $translation?->body_html ?? ($translation?->body ?? null),
            bodyDelta:        null,
            shortDescription: $translation?->short_description ?? null,
            excerpt:          $translation?->excerpt ?? null,
            metaDescription:  null,
            thumbnail:        $thumbnailUrl ?? ($model->thumbnail ?? null),
            banner:           $bannerUrl ?? ($model->banner ?? null),
        );
    }

    // -------------------------------------------------------------------------
    // Helper methods (used by views / other services)
    // -------------------------------------------------------------------------

    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'author_id'        => $this->authorId,
            'status'           => $this->status,
            'published_at'     => $this->publishedAt,
            'categories'       => $this->categories,
            'tags'             => $this->tags,
            'category_id'      => $this->categoryId,
            'reading_time'     => $this->readingTime,
            'views'            => $this->views,
            'created_at'       => $this->createdAt,
            'updated_at'       => $this->updatedAt,
            'slug'             => $this->slug,
            'title'            => $this->title,
            'short_description'=> $this->shortDescription,
        ];
    }

    public function hasFeaturedImage(): bool
    {
        return !empty($this->thumbnail) || !empty($this->banner);
    }

    public function isPublished(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        if ($this->publishedAt === null) {
            return true;
        }

        return \Carbon\Carbon::parse($this->publishedAt)->isPast();
    }

    public function getPublishedAt(): ?\Carbon\Carbon
    {
        return $this->publishedAt ? \Carbon\Carbon::parse($this->publishedAt) : null;
    }

    public function getCreatedAt(): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($this->createdAt);
    }

    public function getUpdatedAt(): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($this->updatedAt);
    }

    /**
     * Magic getter kept for backward compatibility with views that use property
     * access on ArticleDTO (e.g. $dto->published_at, $dto->featured_image_url).
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'published_at'            => $this->getPublishedAt(),
            'created_at'              => $this->getCreatedAt(),
            'updated_at'              => $this->getUpdatedAt(),
            'reading_time'            => $this->readingTime,
            'featured_image_url'      => $this->getFeaturedImageUrl(),
            'featured_image_thumb_url'=> $this->getFeaturedImageThumbUrl(),
            default                   => null,
        };
    }

    public function __call(string $name, array $arguments): mixed
    {
        return match ($name) {
            'hasFeaturedImage' => $this->hasFeaturedImage(),
            default            => null,
        };
    }

    // Stubs — implemented by the media helper when an eloquent model is available.
    private function getFeaturedImageUrl(): ?string  { return null; }
    private function getFeaturedImageThumbUrl(): ?string { return null; }
}


