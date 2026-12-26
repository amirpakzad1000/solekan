<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Standalone;

use Composer\InstalledVersions;
use DomainException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Application\Commands\DeleteCategoryCommand;
use Studiobarg\Category\Application\Commands\UpdateCategoryCommand;
use Studiobarg\Category\Application\Handlers\CreateCategoryHandler;
use Studiobarg\Category\Application\Handlers\DeleteCategoryHandler;
use Studiobarg\Category\Application\Handlers\UpdateCategoryHandler;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Category\Application\Queries\GetAllCategoriesQuery;
use Studiobarg\Category\Application\QueryHandlers\GetAllCategoriesQueryHandler;
use Studiobarg\Category\Domain\Exceptions\CategoryHierarchyException;
use Studiobarg\Category\Domain\Exceptions\CycleDetectedException;
use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\Ports\CategoryMediaPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\Adapters\MediaModuleCategoryMediaAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategoryMediaAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySeoAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySlugAdapter;
use Studiobarg\Category\Infrastructure\Adapters\SlugModuleCategorySlugAdapter;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Category\Providers\CategoryServiceProvider;

final class CategoryPackageTest extends TestCase
{
    private bool $enableRoutes = false;

    public function createApplication(): Application
    {
        $allowed = $this->withIntegrations() ? ['studiobarg/category', 'studiobarg/media', 'studiobarg/slug'] : ['studiobarg/category'];
        $installed = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn ($p) => str_starts_with($p, 'studiobarg/')));
        sort($allowed);
        sort($installed);
        if ($installed !== $allowed) {
            throw new RuntimeException('Run this test only inside the isolated Category fixture.');
        }

        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'array');
            $config->set('session.driver', 'array');
            $config->set('queue.default', 'sync');
            $config->set('media.dispatch_after_response', false);
            if ($this->enableRoutes) {
                $config->set('category.admin_routes_enabled', true);
                $config->set('category.route_prefix', 'manage/taxonomy');
                $config->set('category.route_name_prefix', 'taxonomy.');
            }
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_install_and_generic_localized_queries_without_host_or_per_row_queries(): void
    {
        self::assertCount(1, $this->app->getProviders(CategoryServiceProvider::class));
        self::assertFalse(Route::has('admin.category.index'));
        self::assertInstanceOf(NullCategorySeoAdapter::class, app(CategorySeoPortInterface::class));
        self::assertFalse(app(CategorySeoPortInterface::class)->isAvailable());
        self::assertInstanceOf($this->withIntegrations() ? SlugModuleCategorySlugAdapter::class : NullCategorySlugAdapter::class, app(CategorySlugPortInterface::class));
        self::assertInstanceOf($this->withIntegrations() ? MediaModuleCategoryMediaAdapter::class : NullCategoryMediaAdapter::class, app(CategoryMediaPortInterface::class));
        $this->migrateFixture();

        $registry = app(CategoryContextRegistryInterface::class);
        $registry->register('Products', 'Products');
        self::assertTrue($registry->has(' PRODUCTS '));
        $blog = $this->create('blog', 'Article category');
        $product = $this->create('products', 'Product category');
        $fallback = $this->create('products', null);
        $this->create('products', 'Hidden product', active: false);

        app()->setLocale('fa');
        $queries = app(ContextCategoryQueryInterface::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $rows = $queries->getByContext('PRODUCTS', 'en');
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        self::assertSame(1, $queryCount);
        self::assertCount(2, $rows);
        $byId = $rows->keyBy('id');
        self::assertSame('Product category', $byId[$product]->title);
        self::assertSame('فارسی', $byId[$fallback]->title);
        self::assertSame($blog, $queries->getByContext('blog', 'en')->first()->id);

        config(['category.query_max_limit' => 1]);
        self::assertCount(1, $queries->getByContext('products', 'en', 5000));
        $read = app(CategoryQueryRepositoryInterface::class);
        self::assertSame('Product category', $read->findById($product, 'en')['name']);
        self::assertSame(1, $read->paginate('en', 5000)['per_page']);
    }

    public function test_tree_context_depth_cycles_and_cached_ancestor_changes(): void
    {
        $this->migrateFixture();
        config(['category.tree.max_depth' => 3]);
        $root = $this->create('blog', 'Root');
        $child = $this->create('blog', 'Child', $root);
        $leaf = $this->create('blog', 'Leaf', $child);
        $foreign = $this->create('products', 'Product root');
        $other = $this->create('blog', 'Other');
        $otherChild = $this->create('blog', 'Other child', $other);

        $read = app(CategoryQueryRepositoryInterface::class);
        self::assertSame(1, (int) $read->findById($root, 'en')['children_count']);
        $tree = $read->getTree(Context::blog(), 'en');
        self::assertSame($leaf, $tree[array_search($root, array_column($tree, 'id'), true)]['children'][0]['children'][0]['id']);
        self::assertSame(['Root', 'Child', 'Leaf'], array_column($read->getBreadcrumb($leaf, 'en'), 'name'));

        $this->assertHierarchyViolation('parent_context', fn () => $this->create('products', 'Invalid', $root));
        $this->assertHierarchyViolation('max_depth', fn () => $this->create('blog', 'Too deep', $leaf));
        $this->assertHierarchyViolation('max_depth', fn () => $this->update($root, 'blog', $otherChild));
        $this->assertHierarchyViolation('parent_context', fn () => $this->update($child, 'blog', $foreign));
        $this->assertHierarchyViolation('context_in_use', fn () => $this->update($root, 'products', null));

        try {
            $this->update($root, 'blog', $leaf);
            self::fail('Cycle must be rejected');
        } catch (CycleDetectedException) {
            self::assertTrue(true);
        }

        $this->update($root, 'blog', null, ['en' => ['name' => 'Renamed']]);
        self::assertSame(['Renamed', 'Child', 'Leaf'], array_column($read->getBreadcrumb($leaf, 'en'), 'name'));
        $this->update($leaf, 'blog', null);
        self::assertSame(['Leaf'], array_column($read->getBreadcrumb($leaf, 'en'), 'name'));
        $this->update($child, 'blog', $root, active: false);
        $visible = app(GetAllCategoriesQueryHandler::class)->handle(new GetAllCategoriesQuery(Context::blog(), 'en', true));
        $rootView = collect($visible)->firstWhere('id', $root);
        self::assertSame([], $rootView->children);
        self::assertSame(1, $rootView->childrenCount);
        self::assertFalse($rootView->canBeDeleted);

        // A non-tagging store also invalidates cached ancestor/child data.
        config(['cache.default' => 'file', 'cache.stores.file.path' => storage_path('framework/cache/category-fixture')]);
        Cache::store('file')->flush();
        self::assertSame('Renamed', $read->findById($root, 'en')['name']);
        $this->update($root, 'blog', null, ['en' => ['name' => 'Updated again']]);
        self::assertSame('Updated again', $read->findById($root, 'en')['name']);
    }

    public function test_host_reference_reader_blocks_deletion_and_context_change_without_caching_counts(): void
    {
        $this->migrateFixture();
        Schema::create('fixture_products', function (Blueprint $table): void {
            $table->id();
            $table->string('category_id', 64)->index();
            $table->softDeletes();
        });
        config(['category.usage_sources' => ['fixture_products' => 'category_id', 'absent_optional_table' => 'category_id']]);
        $id = $this->create('products', 'Used category');
        $handler = app(GetAllCategoriesQueryHandler::class);
        $query = new GetAllCategoriesQuery(Context::fromString('products'), 'en', true, true);
        self::assertTrue($handler->handle($query)[0]->canBeDeleted); // warm structural cache
        DB::table('fixture_products')->insert(['category_id' => $id, 'deleted_at' => now()]);
        $view = $handler->handle($query)[0];
        self::assertSame(1, $view->relatedItemsCount);
        self::assertFalse($view->canBeDeleted);
        try {
            app(DeleteCategoryHandler::class)->handle(new DeleteCategoryCommand($id));
            self::fail('Referenced category must not be deleted.');
        } catch (DomainException) {
            $this->assertDatabaseHas('categories', ['id' => $id]);
        }
        $this->assertHierarchyViolation('context_in_use', fn () => $this->update($id, 'blog', null));

        DB::table('fixture_products')->where('category_id', $id)->delete();
        self::assertTrue($handler->handle($query)[0]->canBeDeleted);
        app(DeleteCategoryHandler::class)->handle(new DeleteCategoryCommand($id));
        $this->assertDatabaseMissing('categories', ['id' => $id]);
        $this->assertDatabaseMissing('category_translations', ['category_id' => $id]);
    }

    public function test_opt_in_admin_custom_prefix_native_gate_and_crud(): void
    {
        $this->enableRoutes = true;
        $this->refreshApplication();
        $this->migrateFixture();
        self::assertFalse(Route::has('admin.category.index'));
        self::assertTrue(Route::has('taxonomy.index'));
        $this->getJson(route('taxonomy.index'))->assertUnauthorized();
        $this->actingAs(\App\Models\User::factory()->create())->getJson(route('taxonomy.index'))->assertForbidden();
        Gate::define('manage categories', static fn ($user) => $user->email === 'manager@example.com');
        $this->actingAs(\App\Models\User::factory()->create(['email' => 'manager@example.com']));
        $this->get(route('taxonomy.create'))->assertOk()
            ->assertSee('translations[fa][name]', false)->assertSee('translations[en][name]', false)
            ->assertDontSee('translations[en][meta_title]', false);
        $data = ['context' => 'blog', 'is_active' => true, 'translations' => [
            'fa' => ['name' => 'دسته تست'], 'en' => ['name' => 'Fixture category'],
        ]];
        $this->post(route('taxonomy.store'), $data)->assertRedirect(route('taxonomy.index', ['context' => 'blog']));
        $id = EloquentCategory::query()->value('id');
        $this->get(route('taxonomy.index'))->assertOk()->assertSee('Fixture category');
        $this->get(route('taxonomy.edit', $id))->assertOk()->assertSee('Fixture category');
        $data['translations']['en']['name'] = 'Edited category';
        $this->put(route('taxonomy.update', $id), $data)->assertRedirect(route('taxonomy.index', ['context' => 'blog']));
        $this->assertDatabaseHas('category_translations', ['category_id' => $id, 'name' => 'Edited category']);
        $this->delete(route('taxonomy.destroy', $id))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_optional_slug_history_and_real_media_cleanup(): void
    {
        if (!$this->withIntegrations()) {
            self::assertFalse(class_exists(\Studiobarg\Slug\Providers\SlugServiceProvider::class));
            self::assertFalse(class_exists(\Studiobarg\Media\Infrastructure\Providers\MediaServiceProvider::class));
            return;
        }

        $this->migrateFixture();
        $id = $this->create('blog', 'Original title', slug: 'original-title');
        $port = app(CategorySlugPortInterface::class);
        self::assertSame('en/categories/original-title', $port->getActiveSlugs($id)['en']);
        self::assertSame('en/categories/original-title', app(CategoryQueryRepositoryInterface::class)->findById($id, 'en')['slug']);
        $this->update($id, 'blog', null, ['en' => ['name' => 'New title', 'slug' => 'new-title']]);
        $this->assertDatabaseHas('slug_histories', ['model_id' => $id, 'old_slug' => 'en/categories/original-title', 'new_slug' => 'en/categories/new-title']);
        self::assertSame('en/categories/new-title', app(CategoryQueryRepositoryInterface::class)->findById($id, 'en')['slug']);

        Storage::fake('local');
        Storage::fake('public');
        $storage = app(\Studiobarg\Media\Domain\Contracts\MediaStorageInterface::class);
        $dto = $storage->store(UploadedFile::fake()->createWithContent('note.txt', 'Category fixture attachment.'), new \Studiobarg\Media\Domain\ValueObjects\MediaContext(
            modelType: EloquentCategory::class, modelId: $id, collection: 'attachments', uploadedBy: 1,
        ));
        $media = \Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel::findOrFail($dto->id);
        $path = $media->getPathRelativeToRoot();
        Storage::disk('public')->assertExists($path);
        app(DeleteCategoryHandler::class)->handle(new DeleteCategoryCommand($id));
        $this->assertDatabaseMissing('slugs', ['model_type' => 'category', 'model_id' => $id]);
        $this->assertDatabaseMissing('media', ['id' => $dto->id]);
        Storage::disk('public')->assertMissing($path);
    }

    private function withIntegrations(): bool
    {
        return getenv('CATEGORY_TEST_WITH_INTEGRATIONS') === '1';
    }

    private function migrateFixture(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        self::assertTrue(Schema::hasColumns('categories', ['id', 'type', 'parent_id']));
        self::assertTrue(Schema::hasColumns('category_translations', ['category_id', 'locale', 'name']));
    }

    private function create(string $context, ?string $english, ?string $parent = null, bool $active = true, ?string $slug = null): string
    {
        $translations = ['fa' => ['name' => 'فارسی']];
        if ($english !== null) {
            $translations['en'] = ['name' => $english, 'slug' => $slug];
        }
        return app(CreateCategoryHandler::class)->handle(new CreateCategoryCommand(Context::fromString($context), $parent, $active, $translations));
    }

    private function update(string $id, string $context, ?string $parent, array $translations = [], ?bool $active = null): void
    {
        app(UpdateCategoryHandler::class)->handle(new UpdateCategoryCommand($id, Context::fromString($context), $parent, $active, $translations));
    }

    private function assertHierarchyViolation(string $reason, callable $action): void
    {
        try {
            $action();
            self::fail('Expected hierarchy violation: ' . $reason);
        } catch (CategoryHierarchyException $e) {
            self::assertSame($reason, $e->reason);
        }
    }
}
