<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\ViewModels;

class PortfolioDetailViewModel
{
    public function __construct(
        public readonly object $portfolio,
        public readonly array $sections,
        public readonly array $relatedPortfolios,
        public readonly array $hybridBlocks,
        public readonly array $services,
    ) {}

    public function hasSections(): bool
    {
        return !empty($this->sections);
    }

    public function hasRelatedPortfolios(): bool
    {
        return !empty($this->relatedPortfolios);
    }

    public function getPublishedSections(): array
    {
        return array_filter($this->sections, fn($s) => ($s->status ?? 1) === 1);
    }
}
