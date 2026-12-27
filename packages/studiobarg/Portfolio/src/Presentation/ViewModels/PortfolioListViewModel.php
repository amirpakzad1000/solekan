<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\ViewModels;

class PortfolioListViewModel
{
    public function __construct(
        public readonly object $portfolios,
        public readonly array $services,
        public readonly ?string $search,
        public readonly ?int $serviceId,
    ) {}

    public function hasFilters(): bool
    {
        return $this->search !== null || $this->serviceId !== null;
    }
}
