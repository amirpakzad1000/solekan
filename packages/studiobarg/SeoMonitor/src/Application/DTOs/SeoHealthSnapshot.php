<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class SeoHealthSnapshot
{
    public function __construct(
        public IndexHealthMetrics $indexHealth,
        public SitemapIntegrityMetrics $sitemapIntegrity,
        public CanonicalDriftMetrics $canonicalDrift,
        public JsonLdHealthMetrics $jsonLdHealth,
        public InternalLinksHealthMetrics $internalLinksHealth,
        public \DateTimeImmutable $scannedAt
    ) {
    }
}
