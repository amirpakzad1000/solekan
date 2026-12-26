<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Commands;

class BulkGenerateSlugCommand
{
    /**
     * @param list<string|int> $modelIds
     */
    public function __construct(
        public readonly string $modelType,
        public readonly array $modelIds,
        public readonly string $locale,
    ) {}
}
