<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class PortfolioSeoData
{
    /**
     * @param string $neighborhoodId
     * @param string $slug
     * @param string $name
     * @param string $citySlug
     * @param string $cityName
     * @param string|null $description
     * @param int $totalListings
     * @param int $activeListings
     * @param array<array{slug: string, title: string, price: float|null, photosCount: int}> $topProperties
     * @param array{latitude: float, longitude: float}|null $geoCentroid
     * @param string|null $canonicalUrl
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $description,
        public ?array $geoCentroid = null,
        public ?string $canonicalUrl = null
    ) {
    }
}
