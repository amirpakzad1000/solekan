<?php


declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

final class CreateArticleDTO
{
    public function __construct(
        public readonly string  $title,
        public readonly ?string $body = null,
        public readonly ?array  $bodyDelta = null,
        public readonly ?string $slug = null,
        public readonly ?string $excerpt = null,

        public readonly ?string $titleEn = null,
        public readonly ?string $slugEn = null,
        public readonly ?string $excerptEn = null,
        public readonly ?array  $bodyDeltaEn = null,
        public readonly ?string $bodyHtmlEn = null,

        public readonly string  $status = 'draft',
        public readonly ?string $categoryId = null,
        public readonly ?string $publishedAt = null,
        public readonly ?string $scheduledAt = null,
        public readonly bool    $isFeatured = false,
        public readonly ?string $authorId = null,
        public readonly array   $tags = [],
    )
    {
    }

    public function toArray(): array
    {
        $translations = [
            'fa' => array_filter([
                'title'      => $this->title,
                'slug'       => $this->slug,
                'body_html'  => $this->body,
                'body_delta' => $this->bodyDelta,
                'excerpt'    => $this->excerpt,
            ], static fn ($value) => $value !== null && $value !== ''),
        ];

        $hasEnDelta = is_array($this->bodyDeltaEn) && !empty($this->bodyDeltaEn['blocks']);

        $enFields = array_filter([
            'title'      => $this->titleEn,
            'slug'       => $this->slugEn,
            'body_html'  => $this->bodyHtmlEn,
            'body_delta' => $hasEnDelta ? $this->bodyDeltaEn : null,
            'excerpt'    => $this->excerptEn,
        ], static fn ($value) => $value !== null && $value !== '' && $value !== []);

        if ($enFields !== []) {
            $translations['en'] = $enFields;
        }

        return [
            'title' => $this->title,
            'body' => $this->body,
            'body_delta' => $this->bodyDelta,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,

            'title_en' => $this->titleEn,
            'slug_en' => $this->slugEn,
            'excerpt_en' => $this->excerptEn,
            'body_delta_en' => $this->bodyDeltaEn,
            'body_html_en' => $this->bodyHtmlEn,

            'status' => $this->status,
            'category_id' => $this->categoryId,
            'published_at' => $this->publishedAt,
            'scheduled_at' => $this->scheduledAt,
            'is_featured' => $this->isFeatured,
            'author_id' => $this->authorId,
            'tags' => $this->tags,
            'translations' => $translations,
        ];
    }

    public function translations(): array
    {
        return $this->toArray()['translations'];
    }
}
