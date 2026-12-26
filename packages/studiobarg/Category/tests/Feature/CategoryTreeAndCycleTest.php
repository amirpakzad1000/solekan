<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Feature;

use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Application\Commands\DeleteCategoryCommand;
use Studiobarg\Category\Application\Commands\UpdateCategoryCommand;
use Studiobarg\Category\Application\Handlers\CreateCategoryHandler;
use Studiobarg\Category\Application\Handlers\DeleteCategoryHandler;
use Studiobarg\Category\Application\Handlers\UpdateCategoryHandler;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Domain\Exceptions\CycleDetectedException;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Tests\TestCase;

final class CategoryTreeAndCycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tree_cycle_prevention_rerooting_safe_deletion_and_cache_invalidation(): void
    {
        config()->set('cache.default', 'array');
        config()->set('category.cache.enabled', true);

        /** @var CreateCategoryHandler $createHandler */
        $createHandler = $this->app->make(CreateCategoryHandler::class);
        /** @var UpdateCategoryHandler $updateHandler */
        $updateHandler = $this->app->make(UpdateCategoryHandler::class);
        /** @var DeleteCategoryHandler $deleteHandler */
        $deleteHandler = $this->app->make(DeleteCategoryHandler::class);
        /** @var CategoryQueryRepositoryInterface $queries */
        $queries = $this->app->make(CategoryQueryRepositoryInterface::class);
        /** @var CategoryRepositoryInterface $repo */
        $repo = $this->app->make(CategoryRepositoryInterface::class);

        $rootId = $createHandler->handle(new CreateCategoryCommand(
            context: Context::blog(),
            parentId: null,
            isActive: true,
            translations: ['fa' => ['name' => 'ریشه'], 'en' => ['name' => 'Root']],
        ));

        $childId = $createHandler->handle(new CreateCategoryCommand(
            context: Context::blog(),
            parentId: $rootId,
            isActive: true,
            translations: ['fa' => ['name' => 'فرزند'], 'en' => ['name' => 'Child']],
        ));

        $grandchildId = $createHandler->handle(new CreateCategoryCommand(
            context: Context::blog(),
            parentId: $childId,
            isActive: true,
            translations: ['fa' => ['name' => 'نوه'], 'en' => ['name' => 'Grandchild']],
        ));

        // Warm cache on plain array driver (non-TaggableStore) and verify tree structure
        $tree = $queries->getTree(Context::blog(), 'en');
        self::assertCount(1, $tree);
        self::assertSame($rootId, $tree[0]['id']);
        self::assertSame($childId, $tree[0]['children'][0]['id']);
        self::assertSame($grandchildId, $tree[0]['children'][0]['children'][0]['id']);

        // Self-parent must throw CycleDetectedException
        try {
            $updateHandler->handle(new UpdateCategoryCommand(
                id: $rootId,
                context: Context::blog(),
                parentId: $rootId,
                isActive: true,
                translations: ['fa' => ['name' => 'ریشه']],
                hasParentId: true,
            ));
            self::fail('Expected CycleDetectedException for self-parent.');
        } catch (CycleDetectedException) {
            // expected
        }

        // Assigning grandchild as parent of root must throw CycleDetectedException
        try {
            $updateHandler->handle(new UpdateCategoryCommand(
                id: $rootId,
                context: Context::blog(),
                parentId: $grandchildId,
                isActive: true,
                translations: ['fa' => ['name' => 'ریشه']],
                hasParentId: true,
            ));
            self::fail('Expected CycleDetectedException for descendant cycle.');
        } catch (CycleDetectedException) {
            // expected
        }

        // Re-rooting grandchild (parent_id = null) must succeed and invalidate cache
        $updateHandler->handle(new UpdateCategoryCommand(
            id: $grandchildId,
            context: Context::blog(),
            parentId: null,
            isActive: true,
            translations: ['fa' => ['name' => 'نوه مستقل'], 'en' => ['name' => 'Standalone Grandchild']],
            hasParentId: true,
        ));

        self::assertNull($repo->findById($grandchildId)?->getParentId());
        $updatedTree = $queries->getTree(Context::blog(), 'en');
        self::assertCount(2, $updatedTree);

        // Deleting root while it still has child must be blocked
        try {
            $deleteHandler->handle(new DeleteCategoryCommand($rootId));
            self::fail('Expected DomainException when deleting parent category with children.');
        } catch (DomainException) {
            // expected
        }

        // Deleting leaves then parent succeeds
        $deleteHandler->handle(new DeleteCategoryCommand($grandchildId));
        $deleteHandler->handle(new DeleteCategoryCommand($childId));
        $deleteHandler->handle(new DeleteCategoryCommand($rootId));

        self::assertNull($repo->findById($rootId));
        self::assertCount(0, $queries->getTree(Context::blog(), 'en'));
    }
}
