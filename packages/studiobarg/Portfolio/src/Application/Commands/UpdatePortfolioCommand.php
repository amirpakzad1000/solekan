<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Commands;

use Studiobarg\Common\Application\Bus\CommandInterface;

final class UpdatePortfolioCommand implements CommandInterface
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly string $title,
        public readonly ?string $slug = null,
        public readonly ?string $description = null,
        public readonly ?string $clientName = null,
        public readonly ?string $projectUrl = null,
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly string $status = 'active',
        public readonly array $serviceIds = [],
        public readonly ?object $featuredImageLarge = null,
        public readonly ?object $featuredImageSmall = null,
        public readonly array $gallery = [],
        public readonly array $documents = [],
        public readonly array $translations = [], // ['fa' => [...], 'en' => [...]]
        public readonly ?string $categoryId = null,
    ) {}
}
