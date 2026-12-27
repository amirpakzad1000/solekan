<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Studiobarg\Team\Application\Commands\ForceDeleteTeamMemberCommand;
use Studiobarg\Team\Domain\Events\TeamMemberDeleted;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSeoPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;

final class ForceDeleteTeamMemberHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamSeoPortInterface $seoPort,
        private readonly TeamMediaPortInterface $mediaPort,
        private readonly TeamEventPublisherInterface $eventPublisher,
        private readonly TeamCacheManagerInterface $cacheManager,
    ) {}

    public function handle(ForceDeleteTeamMemberCommand $command): bool
    {
        $model = $this->repository->findModelById($command->teamMemberId, true);
        if ($model !== null) {
            $this->mediaPort->clearMedia($model);
        }

        $deleted = $this->repository->forceDelete($command->teamMemberId);
        if (! $deleted) {
            return false;
        }

        $this->slugPort->delete($command->teamMemberId);
        $this->seoPort->deleteMemberSeo($command->teamMemberId);
        $this->cacheManager->flushTeamCache();

        $this->eventPublisher->publish(new TeamMemberDeleted(
            teamMemberId: $command->teamMemberId,
            force: true,
        ));

        return true;
    }
}
