<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;
use Studiobarg\Portfolio\Application\Queries\GetActivePortfoliosQuery;
use Studiobarg\Portfolio\Application\Services\FrontPortfolioRepositoryInterface;

final class GetActivePortfoliosHandler implements QueryHandlerInterface
{
    public function __construct(
        private FrontPortfolioRepositoryInterface $repository,
    ) {
    }

    public function handle(QueryInterface $query): object
    {
        assert($query instanceof GetActivePortfoliosQuery);

        $key = "portfolio.active.list.page.{$query->page}";

        return Cache::remember($key, 3600, fn () => $this->repository->paginateActive(
            $query->page,
            $query->perPage,
        ));
    }
}
