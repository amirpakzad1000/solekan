<?php

namespace Studiobarg\Article\Domain\Collections;

class PaginatedResult
{
    public function __construct(
        private iterable $items,
        private int $total,
        private int $perPage,
        private int $currentPage,
        private int $lastPage
    ) {
    }

    public function getItems(): iterable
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
}
