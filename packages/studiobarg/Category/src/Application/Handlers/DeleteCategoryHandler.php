<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Handlers;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Studiobarg\Category\Application\Commands\DeleteCategoryCommand;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Domain\Services\CategoryBehaviorService;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;
use Studiobarg\Category\Infrastructure\Repositories\CategoryTranslationRepository;

final class DeleteCategoryHandler
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly CategoryTranslationRepository $translations,
        private readonly CategoryBehaviorService $behaviorService,
        private readonly CategoryCacheInvalidator $cache,
        private readonly CategoryEventPublisherInterface $eventPublisher,
    ) {}

    public function handle(DeleteCategoryCommand $command): void
    {
        $category = $this->repository->findById($command->id);

        if ($category === null) {
            throw new InvalidArgumentException(
                "Category with ID {$command->id} not found",
            );
        }

        $children = $this->repository->countChildren($command->id);
        $category->setChildrenCount($children);

        $related = $this->behaviorService->getRelatedItemsCount($category);
        $category->setRelatedItemsCount($related);

        $categoryId = $category->getId();
        $context = $category->getContext();
        $parentId = $category->getParentId();
        $isActive = $category->isActive();

        $category->delete();

        DB::transaction(function () use ($category, $categoryId): void {
            $this->translations->deleteForCategory($categoryId);
            $this->repository->delete($category);
        });

        $category->pullEvents();

        try {
            $this->eventPublisher->publishDeleted(
                categoryId: $categoryId,
                context: $context,
                parentId: $parentId,
                isActive: $isActive,
            );
        } finally {
            $this->cache->invalidateAll();
        }
    }
}
