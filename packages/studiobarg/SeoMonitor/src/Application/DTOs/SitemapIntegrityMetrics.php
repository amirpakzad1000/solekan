<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class SitemapIntegrityMetrics
{
    /**
     * @param array<string, array{label: string, total: int, thin: int}> $contexts
     */
    public function __construct(
        public int $totalUrls,
        public int $thinUrlsInSitemap,
        public array $contexts = [],
    ) {
    }
}
