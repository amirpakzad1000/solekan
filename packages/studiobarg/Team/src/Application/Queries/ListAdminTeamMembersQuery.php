<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Queries;

final readonly class ListAdminTeamMembersQuery
{
    public function __construct(
        public ?string $search = null,
        public ?string $department = null,
        public ?bool $isActive = null,
        public string $sortBy = 'sort_order',
        public string $sortDir = 'asc',
        public int $perPage = 15,
    ) {}
}
