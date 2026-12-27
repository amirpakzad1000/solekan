<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class CanonicalDriftMetrics
{
    /**
     * @param array<int, array{slug: string, context: string, canonical: string}> $topFallbackPages
     * @param array<string, array{label: string, sampled: int, self: int, fallback: int}> $contexts
     */
    public function __construct(
        public int $totalSampled,
        public int $selfCanonicalCount,
        public int $fallbackCanonicalCount,
        public float $fallbackPercentage,
        public array $topFallbackPages = [],
        public array $contexts = [],
    ) {
    }
}
