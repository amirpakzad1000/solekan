<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\Category\Domain\Services\CategoryHierarchyGuard;
use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;
use Studiobarg\Category\Infrastructure\Repositories\CategoryTranslationRepository;

final class CreateCategoryHandler
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly CategoryTranslationRepository $translations,
        private readonly CategoryCacheInvalidator $cache,
        private readonly CategoryEventPublisherInterface $eventPublisher,
        private readonly CategoryHierarchyGuard $hierarchy,
    ) {}

    public function handle(CreateCategoryCommand $command): string
    {
        $this->hierarchy->assertPlacement($command->context, $command->parentId, max(1, (int) config('category.tree.max_depth', 10)));

        $id = (string) Str::uuid();

        $category = Category::create(
            id: $id,
            context: $command->context,
            parentId: $command->parentId,
            isActive: $command->isActive
        );

        DB::transaction(function () use ($category, $command): void {
            $this->repository->save($category);

            foreach ($command->translations as $locale => $fields) {
                if (!is_string($locale) || !is_array($fields)) {
                    continue;
                }

                $this->translations->upsert(
                    categoryId: $category->getId(),
                    locale: $locale,
                    fields: $fields,
                );
            }
        });

        $category->pullEvents();

        try {
            $this->eventPublisher->publishCreated(
                categoryId: $category->getId(),
                context: $category->getContext(),
                parentId: $category->getParentId(),
                isActive: $category->isActive(),
                translations: $command->translations,
            );
        } finally {
            $this->cache->invalidateAll();
        }

        return $category->getId();
    }
}
