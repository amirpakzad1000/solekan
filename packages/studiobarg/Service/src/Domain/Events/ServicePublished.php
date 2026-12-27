<?php

namespace Studiobarg\Service\Domain\Events;

use Studiobarg\Service\Domain\Entities\Service;

class ServicePublished
{
    public function __construct(
        public readonly Service $article
    ) {
    }

    /**
     * Get the article ID
     */
    public function getServiceId(): ?int
    {
        return $this->article->getId();
    }

    /**
     * Get the article slug
     */
    public function getServiceSlug(): string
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

