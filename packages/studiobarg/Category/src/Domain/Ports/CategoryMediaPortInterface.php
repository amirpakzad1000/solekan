<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Ports;

interface CategoryMediaPortInterface
{
    /**
     * Return media items or metadata attached to a category, keyed by collection or id.
     *
     * @return array<string, mixed>
     */
    public function getMediaForCategory(string $categoryId): array;

    public function deleteForCategory(string $categoryId): void;
}
