<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;
use Studiobarg\Portfolio\Application\Queries\GetServicesForSelectQuery;

final class GetServicesForSelectHandler implements QueryHandlerInterface
{
    public function handle(QueryInterface $query): Collection
    {
        assert($query instanceof GetServicesForSelectQuery);

        if (!\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled()) {
            return collect();
        }

        try {
            return DB::table('services')
                ->join('service_translations', 'services.id', '=', 'service_translations.service_id')
                ->where('service_translations.locale', app()->getLocale())
                ->select(['services.id', 'service_translations.title'])
                ->orderBy('service_translations.title')
                ->get();
        } catch (\Throwable $e) {
            return collect([]);
        }
    }
}
