<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Application\Contracts\ServiceSeoUrlResolverInterface;

final class LaravelServiceSeoUrlResolver implements ServiceSeoUrlResolverInterface
{
    public function resolveUrl(string $Slug): string
    {
        return "/services/{$Slug}";
    }
}
