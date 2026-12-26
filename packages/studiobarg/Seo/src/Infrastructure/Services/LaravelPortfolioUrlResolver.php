<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Application\Contracts\PortfolioSeoUrlResolverInterface;

final class LaravelPortfolioUrlResolver implements PortfolioSeoUrlResolverInterface
{
    public function resolveUrl(string $slug): string
    {
        return '/portfolios/' . rawurlencode($slug);
    }
}
