<?php


declare(strict_types=1);

namespace Studiobarg\Article\Application\Repositories;

use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Domain\Collections\PaginatedResult;

interface ArticleReadModelInterface
{
    /**
     * @return PaginatedResult (contains ArticleDTOs)
     */
    public function list(ListArticlesQuery $query, string $locale): PaginatedResult;

    /**
     * @return array (contains ArticleDTOs)
     */
    public function getPopular(string $locale, int $limit = 5): array;

    /**
     * @return array (contains ArticleDTOs)
     */
    public function getLatest(string $locale, int $limit = 5): array;

    /** @return array{previous: ?\Studiobarg\Article\Application\DTO\ArticleDTO, next: ?\Studiobarg\Article\Application\DTO\ArticleDTO} */
    public function getAdjacent(string $locale, string $articleId, string $publishedAt): array;
}
