<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Team\Domain\Entities\TeamMember;

interface TeamMemberRepositoryInterface
{
    public function findById(string $id, bool $withTrashed = false): ?TeamMember;

    public function findModelById(string $id, bool $withTrashed = false): ?object;

    public function paginateAdmin(
        ?string $search = null,
        ?string $department = null,
        ?bool $isActive = null,
        string $sortBy = 'sort_order',
        string $sortDir = 'asc',
        int $perPage = 15,
    ): LengthAwarePaginator;

    public function paginateTrashed(int $perPage = 15): LengthAwarePaginator;

    /**
     * @return list<object>
     */
    public function getActiveModels(?int $limit = null, bool $featuredOnly = false): array;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): TeamMember;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): TeamMember;

    public function delete(string $id): bool;

    public function restore(string $id): bool;

    public function forceDelete(string $id): bool;
}
