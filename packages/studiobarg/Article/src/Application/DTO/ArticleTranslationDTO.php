<?php


namespace Studiobarg\Article\Application\DTO;

class ArticleTranslationDTO
{
    public string $id;
    public string $articleId;
    public string $locale;

    public string $title;
    public string $slug;

    public ?string $bodyHtml;
    public array $bodyDelta = [];

    public ?string $excerpt;
    public ?string $shortDescription;

    public string $translationStatus;
    public string $translationProvider;

    public function __construct(
        string  $id,
        string  $articleId,
        string  $locale,
        string  $title,
        string  $slug,
        ?string $bodyHtml,
        array   $bodyDelta,
        ?string $excerpt,
        ?string $shortDescription,
        string  $translationStatus = 'ready',
        string  $translationProvider = 'manual',
    )
    {
        $this->id = $id;
        $this->articleId = $articleId;
        $this->locale = $locale;

        $this->title = $title;
        $this->slug = $slug;

        $this->bodyHtml = $bodyHtml;
        $this->bodyDelta = $bodyDelta;

        $this->excerpt = $excerpt;
        $this->shortDescription = $shortDescription;

        $this->translationStatus = $translationStatus;
        $this->translationProvider = $translationProvider;
    }

    public static function fromModel(\Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel $model): self
    {
        $translation = $model->translations->first();
        return new self(
            id: $model->id,
            articleId: $model->article_id,
            locale: $model->locale,
            title: $translation?->title ?? 'Untitled',
            slug: $translation?->slug ?? '',
            bodyHtml: $translation->body_html ?? '',
            bodyDelta: $translation->body_delta ?? [],
            excerpt: $translation->excerpt ?? '',
            shortDescription: $translation->short_description ?? '',
            translationStatus: $model->translation_status ?? 'ready',
            translationProvider: $model->translation_provider ?? 'manual',
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'article_id' => $this->articleId,
            'locale' => $this->locale,
            'title' => $this->title,
            'slug' => $this->slug,
            'body_html' => $this->bodyHtml,
            'body_delta' => $this->bodyDelta,
            'excerpt' => $this->excerpt,
            'short_description' => $this->shortDescription,
            'translation_status' => $this->translationStatus,
            'translation_provider' => $this->translationProvider,
        ];
    }
}
