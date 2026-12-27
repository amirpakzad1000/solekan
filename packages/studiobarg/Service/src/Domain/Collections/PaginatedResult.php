<?php

namespace Studiobarg\Service\Domain\Collections;

class PaginatedResult
{
    public function __construct(
        private ServiceCollection $items,
        private int $total,
        private int $perPage,
        private int $currentPage,
        private int $lastPage
    ) {
    }

    public function getItems(): ServiceCollection
    {
        return $this->items;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getLastPage(): int
    {
        return $this->lastPage;
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }
}
