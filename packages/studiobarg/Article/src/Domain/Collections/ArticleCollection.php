<?php

namespace Studiobarg\Article\Domain\Collections;

use Studiobarg\Article\Domain\Entities\Article;

class ArticleCollection implements \IteratorAggregate, \Countable
{
    private array $items;

    public function __construct(array $items = [])
    {
        $this->items = array_values($items);
    }


    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return empty($this->items);
    }

    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    public function first(): ?Article
    {
        return $this->items[0] ?? null;
    }

    public function last(): ?Article
    {
        return $this->items[array_key_last($this->items)] ?? null;
    }

    public function map(callable $callback): array
    {
        return array_map($callback, $this->items);
    }

    public function filter(callable $callback): self
    {
        return new self(array_filter($this->items, $callback));
    }

    public function toArray(): array
    {
        return $this->items;
    }

    public function all(): array
    {
        return $this->items;
    }
}
