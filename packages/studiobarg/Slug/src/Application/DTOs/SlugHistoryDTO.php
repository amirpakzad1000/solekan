<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\DTOs;

class SlugHistoryDTO
{
    public function __construct(
        public readonly string $slugId,
        public readonly string $oldPath,
        public readonly string $newPath,
        public readonly string $modelType,
        public readonly string $modelId,
    ) {}
}
