<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

class ArticleDetailDTO
{
    public function __construct(
        public readonly ArticleDTO $article,
        public readonly array $faqs,
        public readonly array $specialOffers,
        public readonly array $portfolios,
        /** @var \Studiobarg\Article\Infrastructure\Models\ArticleModel|null For media conversions */
        public readonly ?object $eloquentModel = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'article' => $this->article->toArray(),
            'faqs' => $this->faqs,
            'special_offers' => $this->specialOffers,
            'portfolios' => $this->portfolios,
        ];
    }
}

