<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;
use Studiobarg\Portfolio\Application\Queries\GetRelatedPortfoliosQuery;
use Studiobarg\Portfolio\Application\Services\FrontPortfolioRepositoryInterface;

final class GetRelatedPortfoliosHandler implements QueryHandlerInterface
{
    public function __construct(
        private FrontPortfolioRepositoryInterface $repository,
    ) {
    }

    public function handle(QueryInterface $query): array
    {
        assert($query instanceof GetRelatedPortfoliosQuery);

        return $this->repository->getRelated(
            $query->portfolioId,
            $query->limit,
        );
    }
}
