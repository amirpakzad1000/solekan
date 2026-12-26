<?php

namespace Studiobarg\Article\Domain\Events;

use Studiobarg\Article\Domain\Entities\Article;

class ArticlePublished
{
    public function __construct(
        public readonly Article $article
    ) {
    }

    /**
     * Get the article ID
     */
    public function getArticleId(): ?int
    {
        return $this->article->getId();
    }

    /**
     * Get the article slug
     */
    public function getArticleSlug(): string
    {
        return $this->article->getSlug()->getValue();
    }

    /**
     * Get the publish date
     */
    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->article->getPublishedAt();
    }

    /**
     * Get the author ID
     */
    public function getAuthorId(): ?int
    {
        return $this->article->getAuthorId();
    }
}

