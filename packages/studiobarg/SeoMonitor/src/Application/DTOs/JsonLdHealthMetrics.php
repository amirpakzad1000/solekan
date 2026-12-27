<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class JsonLdHealthMetrics
{
    /**
     * @param array<int, array{slug: string, context: string, issue: string}> $issueDetails
     * @param array<string, array{label: string, checked: int, valid: int, invalid: int, missing: int, offer_issues: int}> $contexts
     */
    public function __construct(
        public int $totalChecked,
        public int $validJsonLd,
        public int $invalidJsonLd,
        public int $missingJsonLd,
        public int $incorrectAvailability,
        public array $issueDetails = [],
        public array $contexts = [],
    ) {
    }
}
