<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSlugPortInterface;

final class SeoModuleSlugAdapter implements SeoMonitorSlugPortInterface
{
    public function __construct(
        private readonly BaseUrlProviderInterface $baseUrlProvider
    ) {
    }

    public function getBaseUrl(): string
    {
        return rtrim($this->baseUrlProvider->getBaseUrl(), '/');
    }

    public function normalizePath(string $slug): string
    {
        return ltrim(trim($slug), '/');
    }
}
