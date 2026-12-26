<?php

namespace Studiobarg\Article\Domain\Events;

use Studiobarg\Article\Domain\Entities\Article;

class ArticleDeleted
{
    public function __construct(
        public readonly Article $article,
        public readonly bool $forceDelete = false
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
     * Check if this is a force delete
     */
    public function isForceDelete(): bool
    {
        return $this->forceDelete;
    }
}

