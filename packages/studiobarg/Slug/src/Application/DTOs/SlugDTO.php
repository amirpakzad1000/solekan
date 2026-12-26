<?php
// Studiobarg/Slug/Application/DTOs/SlugDTO.php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\DTOs;

final readonly class SlugDTO
{
    public function __construct(
        public string $source,         // متن اصلی (مثلاً عنوان مقاله)
        public string $locale,
        public string $modelType,
        public string    $modelId,
        public string $patternType,    // article, property, ...
        public array  $patternVariables = [],
    ) {}
}
