<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;
use Studiobarg\Portfolio\Application\Queries\FindPortfolioByIdQuery;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

final class FindPortfolioByIdHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): ?PortfolioModel
    {
        assert($query instanceof FindPortfolioByIdQuery);

        $builder = $query->withTrashed
            ? PortfolioModel::withTrashed()
            : PortfolioModel::query();

        return $builder->with(PortfolioModel::withServiceRelations(['translations', 'sections.translations', 'media']))->find($query->id);
    }
}
