<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class IndexHealthMetrics
{
    /**
     * @param array<string, array{label: string, indexable: int, noindex: int}> $contexts
     */
    public function __construct(
        public int $totalIndexable,
        public int $totalNoindex,
        public array $contexts = []
    ) {
    }
}
