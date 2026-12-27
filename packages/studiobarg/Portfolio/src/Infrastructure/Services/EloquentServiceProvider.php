<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Studiobarg\Portfolio\Domain\Interfaces\ServiceProviderInterface;

class EloquentServiceProvider implements ServiceProviderInterface
{
    /**
     * @param array<string> $serviceIds
     * @return array<array{id: string, title: string}>
     */
    public function getServicesByIds(array $serviceIds): array
    {
        if (empty($serviceIds) || !\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled()) {
            return [];
        }

        try {
            return DB::table('services')
                ->join('service_translations', 'services.id', '=', 'service_translations.service_id')
                ->whereIn('services.id', $serviceIds)
                ->where('service_translations.locale', app()->getLocale())
                ->select(['services.id', 'service_translations.title'])
                ->get()
                ->map(fn ($row) => ['id' => (string) $row->id, 'title' => $row->title])
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
