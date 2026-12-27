<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class TeamSeoHeadDTO
{
    /**
     * @param array<string, string> $hreflangAlternates
     * @param array<string, mixed> $jsonLd
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonicalUrl,
        public array $hreflangAlternates = [],
        public array $jsonLd = [],
        public string $html = '',
    ) {}
}
