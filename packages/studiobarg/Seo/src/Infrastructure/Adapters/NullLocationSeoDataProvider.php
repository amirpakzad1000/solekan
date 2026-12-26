<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Studiobarg\Seo\Application\Contracts\LocationSeoDataProviderInterface;
use Studiobarg\Seo\Application\DTOs\{CitySeoData, NeighborhoodSeoData};

final class NullLocationSeoDataProvider implements LocationSeoDataProviderInterface
{
    public function getCitySeoData(string $citySlug): ?CitySeoData { return null; }
    public function getNeighborhoodSeoData(string $citySlug, string $neighborhoodSlug): ?NeighborhoodSeoData { return null; }
}
