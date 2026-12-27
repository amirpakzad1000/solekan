<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Events;

use DateTimeImmutable;

final readonly class SeoAlertRaised
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $alertId,
        public string $type,
        public string $severity,
        public string $message,
        public array $metadata = [],
        public ?string $seoableType = null,
        public ?string $seoableId = null,
        public ?DateTimeImmutable $detectedAt = null,
    ) {
    }
}
