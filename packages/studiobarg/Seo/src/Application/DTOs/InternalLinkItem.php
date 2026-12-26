<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\DTOs;

final readonly class InternalLinkItem
{
    public function __construct(
        public string $title,
        public string $url,
        public string $type
    ) {
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'url' => $this->url,
            'type' => $this->type,
        ];
    }
}
