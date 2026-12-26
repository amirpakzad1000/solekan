<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Studiobarg\Tag\Application\Commands\DeleteTagCommand;
use Studiobarg\Tag\Domain\Events\TagDeleted;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;

final class DeleteTagHandler
{
    public function __construct(
        private readonly TagRepositoryInterface $repository,
        private readonly ?TagEventPublisherInterface $eventPublisher = null,
        private readonly ?TagSlugPortInterface $slugPort = null,
        private readonly ?TagCacheManager $cacheManager = null,
    ) {}

    public function handle(DeleteTagCommand $command): void
    {
        DB::transaction(function () use ($command): void {
            $tag = $this->repository->findById($command->tagId);

            if (!$tag) {
                return;
            }

            $tag->delete();
            $this->repository->delete($tag->getId());

            $domainEvents = $tag->pullEvents();

            DB::afterCommit(function () use ($domainEvents, $command): void {
                $this->slugPort?->deleteSlugs($command->tagId);

                foreach ($domainEvents as $event) {
                    if ($event instanceof TagDeleted) {
                        $this->eventPublisher?->publishDeleted((string) $event->tagId);
                    }
                }

                $cache = $this->cacheManager ?? (function_exists('app') && app()->bound(TagCacheManager::class) ? app(TagCacheManager::class) : null);
                $cache?->invalidateTag($command->tagId);
            });
        });
    }
}
