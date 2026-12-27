<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Team\Application\Queries\ListAdminTeamMembersQuery;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;

final class ListAdminTeamMembersHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
    ) {}

    public function handle(ListAdminTeamMembersQuery $query): LengthAwarePaginator
    {
        return $this->repository->paginateAdmin(
            search: $query->search,
            department: $query->department,
            isActive: $query->isActive,
            sortBy: $query->sortBy,
            sortDir: $query->sortDir,
            perPage: $query->perPage,
        );
    }
}
