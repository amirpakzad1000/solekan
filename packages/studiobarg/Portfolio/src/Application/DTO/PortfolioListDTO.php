<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\DTO;

final class PortfolioListDTO
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly string $status,
        public readonly ?string $clientName,
        public readonly ?string $createdAt,
    ) {}
}
