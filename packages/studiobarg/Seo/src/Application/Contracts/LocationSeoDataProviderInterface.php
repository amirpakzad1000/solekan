<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Contracts;

use Studiobarg\Seo\Application\DTOs\CitySeoData;
use Studiobarg\Seo\Application\DTOs\NeighborhoodSeoData;

interface LocationSeoDataProviderInterface
{
    public function getCitySeoData(string $citySlug): ?CitySeoData;
    
    public function getNeighborhoodSeoData(string $citySlug, string $neighborhoodSlug): ?NeighborhoodSeoData;
}
