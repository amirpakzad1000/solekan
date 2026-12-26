<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class InternalLinks
{
    /**
     * @param array<InternalLinkItem> $parents
     * @param array<InternalLinkItem> $siblings
     * @param array<InternalLinkItem> $related
     */
    public function __construct(
        public array $parents = [],
        public array $siblings = [],
        public array $related = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'parents' => array_map(fn(InternalLinkItem $item) => $item->toArray(), $this->parents),
            'siblings' => array_map(fn(InternalLinkItem $item) => $item->toArray(), $this->siblings),
            'related' => array_map(fn(InternalLinkItem $item) => $item->toArray(), $this->related),
        ];
    }
}
