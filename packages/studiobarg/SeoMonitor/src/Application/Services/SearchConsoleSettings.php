<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Carbon\CarbonImmutable;

final class SearchConsoleSettings
{
    public function enabled(): bool
    {
        return (bool) config('seo-monitor.search_console.enabled', false);
    }

    public function property(): string
    {
        $property = trim((string) config('seo-monitor.search_console.property', ''));
        if (preg_match('/^sc-domain:[a-z0-9.-]+$/iD', $property)) {
            return $property;
        }

        $parts = parse_url($property);
        if (is_array($parts) && in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            && ! empty($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['query']) && ! isset($parts['fragment'])
            && filter_var($property, FILTER_VALIDATE_URL) && str_ends_with($property, '/')) {
            return $property;
        }

        throw new SearchConsoleException('Configure an exact Search Console property (sc-domain:example.com or https://example.com/).');
    }

    public function key(): string
    {
        return hash('sha256', $this->property());
    }

    public function latestDate(): CarbonImmutable
    {
        // Google reports Search Analytics dates in Pacific Time; allow for processing lag.
        return CarbonImmutable::now('America/Los_Angeles')->startOfDay()->subDays(3);
    }

    public function rowCap(): int
    {
        return max(100, min(25000, (int) config('seo-monitor.search_console.row_limit', 5000)));
    }
}
