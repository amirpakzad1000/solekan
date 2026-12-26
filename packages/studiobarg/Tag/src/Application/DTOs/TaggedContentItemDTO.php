<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\DTOs;

final class TaggedContentItemDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly ?string $url,
        public readonly ?string $thumbnailUrl,
        public readonly ?string $publishedAtFormatted,
        public readonly ?string $categoryName = null,
        public readonly ?string $categoryUrl = null,
        public readonly ?string $authorName = null,
        public readonly int $readingTime = 0,
        public readonly ?string $type = 'article',
    ) {
    }
}
