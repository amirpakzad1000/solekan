<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Repositories;

use Studiobarg\Article\Application\DTO\HomeLatestArticleDTO;

/**
 * Read model for home page "Latest Blog & News" section.
 * Returns DTOs only; no domain entities.
 */
interface HomeLatestArticlesReadModelInterface
{
    /**
     * @return list<HomeLatestArticleDTO>
     */
    public function getHomeLatest(int $limit): array;
}
