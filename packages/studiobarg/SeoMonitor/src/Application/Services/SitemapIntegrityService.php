<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\SitemapIntegrityMetrics;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Services\SitemapIntegrityAnalyzer;

final class SitemapIntegrityService
{
    public function __construct(
        private readonly SeoMonitorSeoPortInterface $seoPort,
        private readonly SeoMonitorSourceRegistryInterface $sourceRegistry,
        private readonly SitemapIntegrityAnalyzer $analyzer,
    ) {
    }

    public function compute(): SitemapIntegrityMetrics
    {
        $totalUrls = 0;
        $thinUrls = 0;
        $contexts = [];

        foreach ($this->sourceRegistry->all() as $source) {
            $records = $this->seoPort->findForAudit($source->context);
            $total = 0;
            $thin = 0;

            foreach ($records as $record) {
                if ($record->shouldIncludeInSitemap) {
                    $total++;

                    if ($this->analyzer->isSitemapLeak($record)) {
                        $thin++;
                    }
                }
            }

            $totalUrls += $total;
            $thinUrls += $thin;

            $contexts[$source->context] = [
                'label' => $source->label,
                'total' => $total,
                'thin' => $thin,
            ];
        }

        return new SitemapIntegrityMetrics(
            totalUrls: $totalUrls,
            thinUrlsInSitemap: $thinUrls,
            contexts: $contexts,
        );
    }
}
