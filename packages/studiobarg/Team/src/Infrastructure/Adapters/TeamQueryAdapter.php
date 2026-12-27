<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Team\Application\DTO\HomeTeamMemberDTO;
use Studiobarg\Team\Application\Services\TeamMemberMapper;
use Studiobarg\Team\Domain\Ports\TeamQueryPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;

final class TeamQueryAdapter implements TeamQueryPortInterface
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamMemberMapper $mapper,
        private readonly TeamCacheManagerInterface $cacheManager,
    ) {}

    /**
     * @return list<HomeTeamMemberDTO>
     */
    public function getFeaturedMembers(string $locale, int $limit = 4): array
    {
        $limit = max(1, min(12, $limit));
        $ttl = (int) config('team.cache.ttl', 3600);
        $cacheKey = "team:home:{$locale}:{$limit}";

        return $this->cacheManager->remember($cacheKey, $ttl, function () use ($locale, $limit): array {
            $models = $this->repository->getActiveModels($limit, true);
            if ($models === []) {
                $models = $this->repository->getActiveModels($limit, false);
            }

            $dtos = [];
            foreach ($models as $index => $model) {
                $dtos[] = $this->mapper->toHomeDto($model->toDomainEntity(), $model, $locale, $index);
            }

            return $dtos;
        });
    }

    /**
     * @return list<HomeTeamMemberDTO>
     */
    public function getActiveMembers(string $locale, int $limit = 12): array
    {
        $limit = max(1, min(50, $limit));
        $ttl = (int) config('team.cache.ttl', 3600);
        $cacheKey = "team:active-summary:{$locale}:{$limit}";

        return $this->cacheManager->remember($cacheKey, $ttl, function () use ($locale, $limit): array {
            $models = $this->repository->getActiveModels($limit, false);
            $dtos = [];
            foreach ($models as $index => $model) {
                $dtos[] = $this->mapper->toHomeDto($model->toDomainEntity(), $model, $locale, $index);
            }

            return $dtos;
        });
    }
}
