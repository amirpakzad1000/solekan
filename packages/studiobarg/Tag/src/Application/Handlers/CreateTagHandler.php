<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Domain\Entities\Tag;
use Studiobarg\Tag\Domain\Events\TagCreated;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;

final class CreateTagHandler
{
    public function __construct(
        private readonly TagRepositoryInterface $repository,
        private readonly ?TagEventPublisherInterface $eventPublisher = null,
        private readonly ?TagSlugPortInterface $slugPort = null,
        private readonly ?TagCacheManager $cacheManager = null,
    ) {}

    public function handle(CreateTagCommand $command): string
    {
        return DB::transaction(function () use ($command): string {
            $id = (string) Str::uuid();

            $tag = Tag::create(
                id: $id,
                translationsData: $command->translations
            );

            $this->repository->save($tag);

            $domainEvents = $tag->pullEvents();
            $translations = $command->translations;

            DB::afterCommit(function () use ($domainEvents, $id, $translations): void {
                $this->slugPort?->syncSlugs($id, $translations);

                foreach ($domainEvents as $event) {
                    if ($event instanceof TagCreated) {
                        $this->eventPublisher?->publishCreated((string) $event->tagId, $event->translations);
                    }
                }

                $cache = $this->cacheManager ?? (function_exists('app') && app()->bound(TagCacheManager::class) ? app(TagCacheManager::class) : null);
                $cache?->invalidateTag($id);
            });

            return $id;
        });
    }
}
