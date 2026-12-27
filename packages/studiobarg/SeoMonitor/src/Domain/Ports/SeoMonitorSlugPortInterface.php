<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

interface SeoMonitorSlugPortInterface
{
    public function getBaseUrl(): string;

    public function normalizePath(string $slug): string;
}
