<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\DTO;

final class SectionDTO
{
    public function __construct(
        public readonly ?string $id,
        public readonly string $portfolioId,
        public readonly string $title,
        public readonly string $type,
        public readonly ?string $content,
        public readonly ?string $description,
        public readonly ?string $image,
        public readonly ?string $videoUrl,
        public readonly ?array $metadata,
        public readonly int $order,
        public readonly int $status,
    ) {}
}
