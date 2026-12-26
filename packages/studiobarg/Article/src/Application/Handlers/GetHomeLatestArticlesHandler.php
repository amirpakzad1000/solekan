<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\DTO\HomeLatestArticleDTO;
use Studiobarg\Article\Application\Queries\GetHomeLatestArticlesQuery;
use Studiobarg\Article\Application\Repositories\HomeLatestArticlesReadModelInterface;

final class GetHomeLatestArticlesHandler
{
    public function __construct(
        private readonly HomeLatestArticlesReadModelInterface $readModel
    ) {
    }

    /**
     * @return list<HomeLatestArticleDTO>
     */
    public function handle(GetHomeLatestArticlesQuery $query): array
    {
        return $this->readModel->getHomeLatest($query->limit);
    }
}
