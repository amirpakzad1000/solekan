<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Studiobarg\Team\Application\Commands\DeleteTeamMemberCommand;
use Studiobarg\Team\Domain\Events\TeamMemberDeleted;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;

final class DeleteTeamMemberHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamEventPublisherInterface $eventPublisher,
        private readonly TeamCacheManagerInterface $cacheManager,
    ) {}

    public function handle(DeleteTeamMemberCommand $command): bool
    {
        $deleted = $this->repository->delete($command->teamMemberId);
        if (! $deleted) {
            return false;
        }

        $this->slugPort->deactivate($command->teamMemberId);
        $this->cacheManager->flushTeamCache();

        $this->eventPublisher->publish(new TeamMemberDeleted(
            teamMemberId: $command->teamMemberId,
            force: false,
        ));

        return true;
    }
}
