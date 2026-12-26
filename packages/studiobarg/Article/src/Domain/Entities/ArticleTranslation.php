<?php


namespace Studiobarg\Article\Domain\Entities;

use Studiobarg\Article\Domain\ValueObjects\Locale;

class ArticleTranslation
{
    public function __construct(
        public readonly string $articleId,
        public readonly Locale $locale,
        public string          $title,
        public ?string         $bodyHtml = null,
        public array|string|null $bodyDelta = null,
        public ?string         $excerpt = null,
        public ?string         $shortDescription = null,
        public string          $translationStatus = 'ready',
        public string          $translationProvider = 'manual',
    )
    {
    }

    public function update(
        string      $title,
        ?string     $bodyHtml = null,
        array|string|null $bodyDelta = null,
        ?string     $excerpt = null,
        ?string     $shortDescription = null,
    ): void
    {
        $this->title = $title;
        $this->bodyHtml = $bodyHtml;
        $this->bodyDelta = $bodyDelta;
        $this->excerpt = $excerpt;
        $this->shortDescription = $shortDescription;
    }
}
