<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Ports;

interface CategoryUsageReaderInterface
{
    /** @param list<string> $categoryIds
     *  @return array<string, int> Counts by category ID (missing IDs mean zero).
     */
    public function counts(array $categoryIds): array;
}
