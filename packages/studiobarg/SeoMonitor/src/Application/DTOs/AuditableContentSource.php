<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class AuditableContentSource
{
    public function __construct(
        public string $context,
        public string $label,
        public bool $validateServiceOffers = false,
        public bool $trackInternalLinkHierarchy = false,
    ) {
    }
}
