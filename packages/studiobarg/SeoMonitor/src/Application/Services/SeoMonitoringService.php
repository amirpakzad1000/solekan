<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\SeoHealthSnapshot;

final class SeoMonitoringService
{
    public function __construct(
        private readonly IndexHealthService $indexHealthService,
        private readonly SitemapIntegrityService $sitemapIntegrityService,
        private readonly CanonicalDriftService $canonicalDriftService,
        private readonly JsonLdHealthService $jsonLdHealthService,
        private readonly InternalLinksHealthService $internalLinksHealthService,
        private readonly AlertService $alertService
    ) {
    }

    public function performHealthScan(): SeoHealthSnapshot
    {
        $snapshot = new SeoHealthSnapshot(
            indexHealth: $this->indexHealthService->compute(),
            sitemapIntegrity: $this->sitemapIntegrityService->compute(),
            canonicalDrift: $this->canonicalDriftService->compute(),
            jsonLdHealth: $this->jsonLdHealthService->compute(),
            internalLinksHealth: $this->internalLinksHealthService->compute(),
            scannedAt: new \DateTimeImmutable()
        );

        // Evaluate alert rules and generate alerts
        $this->alertService->evaluateAndGenerateAlerts($snapshot);

        return $snapshot;
    }
}
