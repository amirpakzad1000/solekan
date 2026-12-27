<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Studiobarg\Team\Application\DTO\TeamMemberDTO;
use Studiobarg\Team\Application\Queries\GetTeamMemberDetailQuery;
use Studiobarg\Team\Application\Services\TeamMemberMapper;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;

final class GetTeamMemberDetailHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamMemberMapper $mapper,
    ) {}

    public function handle(GetTeamMemberDetailQuery $query): ?TeamMemberDTO
    {
        $memberId = $query->identifier;

        if ($query->bySlug) {
            $resolvedId = $this->slugPort->findTeamMemberIdBySlug($query->identifier, $query->locale);
            $memberId = $resolvedId ?? $query->identifier;
        }

        $model = $this->repository->findModelById($memberId);
        if ($model === null) {
            return null;
        }

        $entity = $model->toDomainEntity();
        if ($query->onlyActive && ! $entity->isActive) {
            return null;
        }

        return $this->mapper->toDetailDto($entity, $model, $query->locale);
    }
}
