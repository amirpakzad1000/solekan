<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

final class UrlInspectionSettings
{
    public function __construct(private readonly SearchConsoleSettings $searchConsole) {}

    public function enabled(): bool
    {
        return $this->searchConsole->enabled() && (bool) config('seo-monitor.search_console.inspection.enabled', false);
    }

    public function property(): string
    {
        return $this->searchConsole->property();
    }

    public function key(): string
    {
        return $this->searchConsole->key();
    }

    public function dailyLimit(): int
    {
        return max(1, min(200, (int) config('seo-monitor.search_console.inspection.daily_limit', 50)));
    }

    public function batchSize(): int
    {
        return max(1, min(50, (int) config('seo-monitor.search_console.inspection.batch_size', 20)));
    }

    public function recheckDays(): int
    {
        return max(1, min(90, (int) config('seo-monitor.search_console.inspection.recheck_days', 7)));
    }

    public function assertEnabled(): void
    {
        if (! $this->enabled()) {
            throw new SearchConsoleException('URL Inspection is disabled.');
        }
    }

    public function allows(string $url): bool
    {
        if (strlen($url) > 8192 || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return false;
        }
        $path = $parts['path'] ?? '/';
        if (preg_match('~(?:^|/)(?:\.|%2e){1,2}(?:/|$)~i', $path)
            || preg_match('~%2f|%5c~i', $path)) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        if (! str_contains($host, '.') || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || filter_var($host, FILTER_VALIDATE_IP)
            || preg_match('/(?:^|\.)(?:localhost|local|test|invalid|example|internal|lan|home|onion)$/iD', $host)
            || ! in_array($parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80), [80, 443], true)) {
            return false;
        }

        $property = $this->property();
        if (str_starts_with($property, 'sc-domain:')) {
            $domain = strtolower(substr($property, strlen('sc-domain:')));
            return $host === $domain || str_ends_with($host, '.' . $domain);
        }

        // Exact URL-prefix properties include scheme, host and path. No local host rewriting.
        return str_starts_with($url, $property);
    }
}
