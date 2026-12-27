<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\DTO;

final class PortfolioDetailDTO
{
    /**
     * @param SectionDTO[] $sections
     * @param array<array{id: int, title: string}> $services
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly ?string $description,
        public readonly ?string $clientName,
        public readonly ?string $projectUrl,
        public readonly ?string $startDate,
        public readonly ?string $endDate,
        public readonly string $status,
        public readonly array $serviceIds,
        public readonly ?string $featuredImageLarge,
        public readonly ?string $featuredImageSmall,
        public readonly array $gallery,
        public readonly array $documents,
        public readonly array $sections,
        public readonly array $services,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}
}
