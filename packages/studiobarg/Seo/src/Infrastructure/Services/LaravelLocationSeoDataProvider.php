<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Application\Contracts\CityUrlResolverInterface;
use Studiobarg\Seo\Application\Contracts\LocationSeoDataProviderInterface;
use Studiobarg\Seo\Application\Contracts\NeighborhoodUrlResolverInterface;
use Studiobarg\Seo\Application\DTOs\CitySeoData;
use Studiobarg\Seo\Application\DTOs\NeighborhoodSeoData;
use Studiobarg\Seo\Infrastructure\Queries\CitySeoQuery;
use Studiobarg\Seo\Infrastructure\Queries\NeighborhoodSeoQuery;

final class LaravelLocationSeoDataProvider implements LocationSeoDataProviderInterface
{
    public function __construct(
        private readonly CitySeoQuery $cityQuery,
        private readonly NeighborhoodSeoQuery $neighborhoodQuery,
        private readonly CityUrlResolverInterface $cityUrlResolver,
        private readonly NeighborhoodUrlResolverInterface $neighborhoodUrlResolver
    ) {
    }

    public function getCitySeoData(string $citySlug): ?CitySeoData
    {
        $city = $this->cityQuery->findCityBySlug($citySlug);
        
        if ($city === null) {
            return null;
        }

        $counts = $this->cityQuery->countCityListings($city->id);
        $topProperties = $this->cityQuery->getTopPropertiesForCity($city->id, 12);

        $geoCentroid = null;
        if ($city->latitude !== null && $city->longitude !== null) {
            $geoCentroid = [
                'latitude' => (float) $city->latitude,
                'longitude' => (float) $city->longitude,
            ];
        }

        $baseUrl = config('app.url');
        $canonicalUrl = $baseUrl . $this->cityUrlResolver->resolveUrl($city->slug);

        return new CitySeoData(
            cityId: (string) $city->id,
            slug: $city->slug,
            name: $city->name,
            description: $city->description ?? null,
            totalListings: $counts['total'],
            activeListings: $counts['active'],
            topProperties: $topProperties,
            geoCentroid: $geoCentroid,
            canonicalUrl: $canonicalUrl
        );
    }

    public function getNeighborhoodSeoData(string $citySlug, string $neighborhoodSlug): ?NeighborhoodSeoData
    {
        $neighborhood = $this->neighborhoodQuery->findNeighborhoodBySlug($neighborhoodSlug);
        
        if ($neighborhood === null) {
            return null;
        }

        $city = $this->neighborhoodQuery->findCityByNeighborhoodSlug($neighborhoodSlug);
        
        if ($city === null) {
            return null;
        }

        $counts = $this->neighborhoodQuery->countNeighborhoodListings($neighborhood->id);
        $topProperties = $this->neighborhoodQuery->getTopPropertiesForNeighborhood($neighborhood->id, 12);

        $geoCentroid = null;
        if ($neighborhood->latitude !== null && $neighborhood->longitude !== null) {
            $geoCentroid = [
                'latitude' => (float) $neighborhood->latitude,
                'longitude' => (float) $neighborhood->longitude,
            ];
        }

        $baseUrl = config('app.url');
        $canonicalUrl = $baseUrl . $this->neighborhoodUrlResolver->resolveUrl($city->slug, $neighborhood->slug);

        return new NeighborhoodSeoData(
            neighborhoodId: (string) $neighborhood->id,
            slug: $neighborhood->slug,
            name: $neighborhood->name,
            citySlug: $city->slug,
            cityName: $city->name,
            description: $neighborhood->description ?? null,
            totalListings: $counts['total'],
            activeListings: $counts['active'],
            topProperties: $topProperties,
            geoCentroid: $geoCentroid,
            canonicalUrl: $canonicalUrl
        );
    }
}
