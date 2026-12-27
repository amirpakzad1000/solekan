<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Studiobarg\Team\Application\DTO\TeamMemberDTO;
use Studiobarg\Team\Application\Queries\GetActiveTeamMembersQuery;
use Studiobarg\Team\Application\Services\TeamMemberMapper;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;

final class GetActiveTeamMembersHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamMemberMapper $mapper,
        private readonly TeamCacheManagerInterface $cacheManager,
    ) {}

    /**
     * @return list<TeamMemberDTO>
     */
    public function handle(GetActiveTeamMembersQuery $query): array
    {
        $limitKey = $query->limit !== null ? (string) $query->limit : 'all';
        $featuredKey = $query->featuredOnly ? 'featured' : 'active';
        $cacheKey = sprintf('team:list:%s:%s:%s', $query->locale, $featuredKey, $limitKey);
        $ttl = (int) config('team.cache.ttl', 3600);

        return $this->cacheManager->remember($cacheKey, $ttl, function () use ($query): array {
            $models = $this->repository->getActiveModels($query->limit, $query->featuredOnly);
            $dtos = [];
            foreach ($models as $index => $model) {
                $entity = $model->toDomainEntity();
                $dtos[] = $this->mapper->toDetailDto($entity, $model, $query->locale, $index);
            }

            return $dtos;
        });
    }
}
