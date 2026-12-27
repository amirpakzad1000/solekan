<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;
use Studiobarg\Portfolio\Application\Queries\GetTrashedPortfoliosQuery;
use Studiobarg\Portfolio\Application\Services\FrontPortfolioRepositoryInterface;

final class GetTrashedPortfoliosHandler implements QueryHandlerInterface
{
    public function __construct(
        private FrontPortfolioRepositoryInterface $repository,
    ) {
    }

    public function handle(QueryInterface $query): object
    {
        assert($query instanceof GetTrashedPortfoliosQuery);

        return $this->repository->paginateTrashed(
            $query->page,
            $query->perPage,
        );
    }
}
