<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;
use Studiobarg\Portfolio\Application\Queries\GetPortfolioDetailQuery;
use Studiobarg\Portfolio\Application\Services\FrontPortfolioRepositoryInterface;

final class GetPortfolioDetailHandler implements QueryHandlerInterface
{
    public function __construct(
        private FrontPortfolioRepositoryInterface $repository,
    ) {
    }

    public function handle(QueryInterface $query): ?object
    {
        assert($query instanceof GetPortfolioDetailQuery);

        return $this->repository->findBySlug($query->slug);
    }
}
