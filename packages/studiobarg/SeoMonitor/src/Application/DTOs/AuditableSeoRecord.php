<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

final readonly class AuditableSeoRecord
{
    /**
     * @param array<string, mixed>|null $jsonLd
     * @param array<string, mixed>|null $internalLinks
     */
    public function __construct(
        public string $slug,
        public string $context,
        public ?string $canonical,
        public bool $shouldIndex,
        public bool $shouldIncludeInSitemap,
        public ?array $jsonLd = null,
        public ?array $internalLinks = null,
        public ?string $seoableType = null,
        public ?string $seoableId = null,
        public ?string $expectedCanonical = null,
        public bool $schemaExpected = true,
    ) {
    }
}
