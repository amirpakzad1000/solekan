<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSlugPortInterface;

final class ConfigSeoMonitorSlugAdapter implements SeoMonitorSlugPortInterface
{
    public function getBaseUrl(): string
    {
        return rtrim((string) config('app.url', 'http://localhost'), '/');
    }

    public function normalizePath(string $slug): string
    {
        return ltrim(trim($slug), '/');
    }
}
