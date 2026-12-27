<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Studiobarg\Team\Application\Commands\RestoreTeamMemberCommand;
use Studiobarg\Team\Domain\Events\TeamMemberRestored;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;

final class RestoreTeamMemberHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamEventPublisherInterface $eventPublisher,
        private readonly TeamCacheManagerInterface $cacheManager,
    ) {}

    public function handle(RestoreTeamMemberCommand $command): bool
    {
        $restored = $this->repository->restore($command->teamMemberId);
        if (! $restored) {
            return false;
        }

        $member = $this->repository->findById($command->teamMemberId);
        if ($member !== null) {
            $translations = [];
            foreach ($member->translations as $locale => $trans) {
                $translations[$locale] = ['name' => $trans->name];
            }
            $this->slugPort->syncCreated($member->id->value, $translations);
        }

        $this->cacheManager->flushTeamCache();

        $this->eventPublisher->publish(new TeamMemberRestored($command->teamMemberId));

        return true;
    }
}
