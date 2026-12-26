<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Handlers;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Studiobarg\Tag\Application\Commands\UpdateTagCommand;
use Studiobarg\Tag\Domain\Events\TagUpdated;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;

final class UpdateTagHandler
{
    public function __construct(
        private readonly TagRepositoryInterface $repository,
        private readonly ?TagEventPublisherInterface $eventPublisher = null,
        private readonly ?TagSlugPortInterface $slugPort = null,
        private readonly ?TagCacheManager $cacheManager = null,
    ) {}

    public function handle(UpdateTagCommand $command): void
    {
        DB::transaction(function () use ($command): void {
            $tag = $this->repository->findById($command->tagId);

            if (!$tag) {
                throw new InvalidArgumentException('Tag not found.');
            }

            $tag->update($command->translations);
            $this->repository->save($tag);

            $domainEvents = $tag->pullEvents();
            $translations = $command->translations;

            DB::afterCommit(function () use ($domainEvents, $command, $translations): void {
                $this->slugPort?->syncSlugs($command->tagId, $translations);

                foreach ($domainEvents as $event) {
                    if ($event instanceof TagUpdated) {
                        $this->eventPublisher?->publishUpdated((string) $event->tagId, $event->translations);
                    }
                }

                $cache = $this->cacheManager ?? (function_exists('app') && app()->bound(TagCacheManager::class) ? app(TagCacheManager::class) : null);
                $cache?->invalidateTag($command->tagId);
            });
        });
    }
}
