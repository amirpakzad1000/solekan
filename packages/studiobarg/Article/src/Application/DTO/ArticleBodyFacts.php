<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\DTO;

final readonly class ArticleBodyFacts
{
    /** @param list<string> $internalPaths Distinct local destination paths, not verified HTTP statuses. */
    public function __construct(
        public string $text,
        public int $words,
        public int $subheadings,
        public int $bodyH1s,
        public int $imagesWithoutAlt,
        public array $internalPaths,
        public bool $analyzed = true,
    ) {}
}
