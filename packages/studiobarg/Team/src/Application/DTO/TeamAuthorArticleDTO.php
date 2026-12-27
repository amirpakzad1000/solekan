<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class TeamAuthorArticleDTO
{
    public function __construct(
        public string $id,
        public string $title,
        public string $slug,
        public string $url,
        public string $publishedAtLabel = '',
    ) {}
}
