<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Queries;

use Illuminate\Support\Facades\DB;

final class PortfolioSeoQuery
{
    public function findPortfolioBySlug(string $slug): ?object
    {
        return DB::table('portfolios')
            ->where('slug', $slug)
            ->first(['id', 'slug', 'name', 'city_id', 'description', 'latitude', 'longitude']);
    }

    public function countPortfolioListings(string $neighborhoodId): array
    {
        $result = DB::table('services')
            ->where('portfolio_id', $neighborhoodId)
            ->whereNull('deleted_at')
            ->selectRaw('
                COUNT(*) as total,
                COUNT(CASE WHEN status = "published" THEN 1 END) as active
            ')
            ->first();

        return [
            'total' => (int) ($result->total ?? 0),
            'active' => (int) ($result->active ?? 0),
        ];
    }

    /**
     * Get top services for a neighborhood
     * 
     * @param string $neighborhoodId
     * @param int $limit
     * @return array<array{slug: string, title: string, price: float|null, photosCount: int}>
     */
    public function getTopServicesForPortfolio(string $neighborhoodId, int $limit = 12): array
    {
        $services = DB::table('services')
            ->where('portfolio_id', $neighborhoodId)
            ->where('status', 'published')
            ->whereNull('deleted_at')
            ->orderByRaw('CASE WHEN featured = 1 THEN 0 ELSE 1 END')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get(['id', 'slug', 'title', 'price']);

        $propertyIds = $services->pluck('id')->toArray();
        
        if (empty($propertyIds)) {
            return [];
        }

        $photoCounts = DB::table('media')
            ->where('model_type', 'Studiobarg\Service\Infrastructure\Models\ServiceModel')
            ->whereIn('model_id', $propertyIds)
            ->where('collection_name', 'property_images')
            ->groupBy('model_id')
            ->pluck(DB::raw('COUNT(*) as count'), 'model_id')
            ->toArray();

        return $services->map(function ($property) use ($photoCounts) {
            return [
                'slug' => $property->slug,
                'title' => $property->title,
                'price' => $property->price ? (float) $property->price : null,
                'photosCount' => (int) ($photoCounts[$property->id] ?? 0),
            ];
        })->toArray();
    }

    public function findServiceByPortfolioSlug(string $neighborhoodSlug): ?object
    {
        return DB::table('portfolios')
            ->join('services', 'portfolios.service_id', '=', 'service.id')
            ->where('portfolios.slug', $neighborhoodSlug)
            ->first(['services.id', 'services.slug', 'services.title']);
    }
}
