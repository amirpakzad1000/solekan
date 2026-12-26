<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Article\Domain\Collections\PaginatedResult;

final class ListArticlesHandler
{
    public function __construct(
        private ArticleReadModelInterface $readModel
    ) {
    }

    public function handle(ListArticlesQuery $query): PaginatedResult
    {
        $locale = app()->getLocale() ?: 'fa';
        return $this->readModel->list($query, $locale);
    }
}