<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\SeoMonitor\Application\Services\CrawlUrlPolicy;
use Studiobarg\SeoMonitor\Application\Services\InternalLinkReportStore;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlSeedSourceInterface;

final class StoredCrawlSeeds implements CrawlSeedSourceInterface
{
    public function __construct(
        private readonly CrawlUrlPolicy $urls,
        private readonly InternalLinkReportStore $links,
    ) {}

    public function seeds(): array
    {
        $roots = [];
        $warnings = [];
        $expected = [];
        $inventoryAt = null;
        $locales = (array) config('seo-monitor.crawler_routes.locales', ['fa', 'en']);
        foreach ((array) config('seo-monitor.crawler_routes.entry', []) as $name) {
            $route = is_string($name) ? Route::getRoutes()->getByName($name) : null;
            if ($route === null) {
                continue;
            }
            $parameters = in_array('locale', $route->parameterNames(), true)
                ? array_map(static fn ($locale): array => ['locale' => $locale], $locales)
                : [[]];
            foreach ($parameters as $params) {
                try {
                    $url = $this->urls->page(route($name, $params, false));
                    if ($url !== null) {
                        $roots[] = $url;
                    }
                } catch (\Throwable) {
                    $warnings[] = 'entry_route_unavailable';
                }
            }
        }

        // Phase 13 already vetted publication, locale, active slug and canonical.
        // Do not infer an index expectation from arbitrary linked pages.
        try {
            $report = $this->links->latest();
            if ($report && \Carbon\CarbonImmutable::parse($report['scanned_at'])->gte(now()->subDays(7))) {
                $inventoryAt = $report['scanned_at'];
                foreach ($report['pages'] as $page) {
                    $url = $this->urls->page($page['url']);
                    if ($url !== null) {
                        $expected[] = $url;
                    }
                }
            } else {
                $warnings[] = 'inventory_missing_or_stale';
            }
        } catch (\Throwable $exception) {
            report($exception);
            $warnings[] = 'inventory_unavailable';
        }

        return [
            'roots' => array_values(array_unique($roots)), 'expected' => array_values(array_unique($expected)),
            'inventory_at' => $inventoryAt, 'warnings' => array_values(array_unique($warnings)),
        ];
    }
}
