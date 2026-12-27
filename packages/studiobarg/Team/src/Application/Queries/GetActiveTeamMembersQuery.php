<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Queries;

final readonly class GetActiveTeamMembersQuery
{
    public function __construct(
        public string $locale,
        public ?int $limit = null,
        public bool $featuredOnly = false,
    ) {}
}
