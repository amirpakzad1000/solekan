<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Handlers;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Studiobarg\Category\Domain\Services\CategoryHierarchyGuard;
use Studiobarg\Category\Application\Commands\UpdateCategoryCommand;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;
use Studiobarg\Category\Infrastructure\Repositories\CategoryTranslationRepository;

final class UpdateCategoryHandler
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly CategoryTranslationRepository $translations,
        private readonly CategoryCacheInvalidator $cache,
        private readonly CategoryEventPublisherInterface $eventPublisher,
        private readonly CategoryHierarchyGuard $hierarchy,
    ) {}

    public function handle(UpdateCategoryCommand $command): void
    {
        $category = $this->repository->findById($command->id);
        if ($category === null) {
            throw new InvalidArgumentException("Category '{$command->id}' not found.");
        }

        $previousParentId = $category->getParentId();
        $previousContext = $category->getContext();

        if ($command->isActive !== null && $command->isActive !== $category->isActive()) {
            $command->isActive
                ? $category->activate()
                : $category->deactivate();
        }

        $parentId = $command->hasParentId ? $command->parentId : $category->getParentId();
        if ($parentId !== $previousParentId || !$previousContext->equals($command->context)) {
            $this->hierarchy->assertPlacement(
                $command->context, $parentId, max(1, (int) config('category.tree.max_depth', 10)), $category,
            );
            $category->changeParent($parentId);
            $category->changeContext($command->context);
        }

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

        $changes = [];
        $baseLocale = (string) config('category.default_locale', 'fa');
        if (isset($command->translations[$baseLocale]['name'])) {
            $changes['name'] = ['new' => $command->translations[$baseLocale]['name']];
        }

        try {
            $this->eventPublisher->publishUpdated(
                categoryId: $category->getId(),
                context: $category->getContext(),
                parentId: $category->getParentId(),
                isActive: $category->isActive(),
                translations: $command->translations,
                changes: $changes,
            );
        } finally {
            $this->cache->invalidateAll();
        }
    }
}
