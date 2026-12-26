<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Queries;

final class ListMediaQuery
{
    public function __construct(
        public readonly ?string $modelType = null,
        public readonly ?string $collectionName = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?string $search = null,
        public readonly bool $orphanOnly = false,
        public readonly ?string $mimeType = null,
        public readonly int $perPage = 24,
        public readonly int $page = 1
    ) {
    }
}
