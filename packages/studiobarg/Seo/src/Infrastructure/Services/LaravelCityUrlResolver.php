<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Application\Contracts\CityUrlResolverInterface;

final class LaravelCityUrlResolver implements CityUrlResolverInterface
{
    public function resolveUrl(string $citySlug): string
    {
        return '/property?city=' . $citySlug;
    }
}
