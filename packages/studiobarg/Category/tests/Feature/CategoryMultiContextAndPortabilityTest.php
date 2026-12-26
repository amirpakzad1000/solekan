<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Application\Handlers\CreateCategoryHandler;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\Ports\CategoryMediaPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\Adapters\LaravelCategoryEventPublisher;
use Studiobarg\Category\Infrastructure\Adapters\NullCategoryMediaAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySeoAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySlugAdapter;
use Tests\TestCase;

final class CategoryMultiContextAndPortabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_migrations_create_portable_string_64_schema(): void
    {
        self::assertTrue(Schema::hasTable('categories'));
        self::assertTrue(Schema::hasColumns('categories', ['id', 'parent_id', 'type', 'is_active']));
        self::assertFalse(Schema::hasColumn('categories', 'context'));

        self::assertTrue(Schema::hasTable('category_translations'));
        self::assertTrue(Schema::hasColumns('category_translations', ['id', 'category_id', 'locale', 'name', 'description']));
    }

    public function test_host_modules_register_contexts_and_queries_isolate_by_context(): void
    {
        /** @var CategoryContextRegistryInterface $registry */
        $registry = $this->app->make(CategoryContextRegistryInterface::class);
        self::assertTrue($registry->has('blog'));
        self::assertTrue($registry->has('service'));
        self::assertTrue($registry->has('portfolio'));

        $registry->register('product', 'محصولات');
        self::assertTrue($registry->has('product'));

        /** @var CreateCategoryHandler $create */
        $create = $this->app->make(CreateCategoryHandler::class);
        $create->handle(new CreateCategoryCommand(
            context: Context::fromString('Blog'),
            parentId: null,
            isActive: true,
            translations: ['en' => ['name' => 'Tech Blog'], 'fa' => ['name' => 'تکنولوژی']],
        ));
        $create->handle(new CreateCategoryCommand(
            context: Context::fromString('Service'),
            parentId: null,
            isActive: true,
            translations: ['en' => ['name' => 'Web Design'], 'fa' => ['name' => 'طراحی وب']],
        ));
        $create->handle(new CreateCategoryCommand(
            context: Context::fromString('product'),
            parentId: null,
            isActive: true,
            translations: ['en' => ['name' => 'SaaS'], 'fa' => ['name' => 'سرویس ابری']],
        ));

        /** @var ContextCategoryQueryInterface $contextQuery */
        $contextQuery = $this->app->make(ContextCategoryQueryInterface::class);

        $blogCats = $contextQuery->getByContext('Blog', 'en');
        $serviceCats = $contextQuery->getByContext('service', 'en');
        $productCats = $contextQuery->getByContext('PRODUCT', 'en');

        self::assertCount(1, $blogCats);
        self::assertSame('Tech Blog', $blogCats->first()->title);

        self::assertCount(1, $serviceCats);
        self::assertSame('Web Design', $serviceCats->first()->title);

        self::assertCount(1, $productCats);
        self::assertSame('SaaS', $productCats->first()->title);
    }

    public function test_standalone_mode_works_with_null_ports_and_laravel_event_publisher(): void
    {
        $this->app->bind(CategorySlugPortInterface::class, NullCategorySlugAdapter::class);
        $this->app->bind(CategorySeoPortInterface::class, NullCategorySeoAdapter::class);
        $this->app->bind(CategoryMediaPortInterface::class, NullCategoryMediaAdapter::class);
        $this->app->bind(CategoryEventPublisherInterface::class, LaravelCategoryEventPublisher::class);

        /** @var CreateCategoryHandler $create */
        $create = $this->app->make(CreateCategoryHandler::class);
        $id = $create->handle(new CreateCategoryCommand(
            context: Context::blog(),
            parentId: null,
            isActive: true,
            translations: ['fa' => ['name' => 'مستقل'], 'en' => ['name' => 'Standalone']],
        ));

        /** @var CategoryQueryRepositoryInterface $queries */
        $queries = $this->app->make(CategoryQueryRepositoryInterface::class);
        $editData = $queries->findForEdit($id);

        self::assertNotNull($editData);
        self::assertSame('Standalone', $editData['name']['en']);
        self::assertSame([], $editData['slug']);
        self::assertSame([], $queries->findSeoData($id));
    }
}
