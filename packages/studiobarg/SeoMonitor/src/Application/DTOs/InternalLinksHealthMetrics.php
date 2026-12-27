<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class InternalLinksHealthMetrics
{
    /**
     * @param array<int, array<string, mixed>> $brokenLinkDetails
     * @param array<string, array{label: string, with_links: int, without_parents: int, without_siblings: int, broken: int}> $contexts
     */
    public function __construct(
        public int $totalWithLinks,
        public int $pagesWithoutParents,
        public int $pagesWithoutSiblings,
        public int $brokenLinkCandidates,
        public array $brokenLinkDetails = [],
        public array $contexts = []
    ) {
    }
}
