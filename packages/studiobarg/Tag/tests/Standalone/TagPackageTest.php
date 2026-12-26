<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Standalone;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Application\Commands\DeleteTagCommand;
use Studiobarg\Tag\Application\Handlers\CreateTagHandler;
use Studiobarg\Tag\Application\Handlers\DeleteTagHandler;
use Studiobarg\Tag\Application\Services\TagAssignmentService;
use Studiobarg\Tag\Domain\Events\TagCreated;
use Studiobarg\Tag\Domain\Ports\TagContentPortInterface;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;
use Studiobarg\Tag\Domain\Ports\TaggableModelInterface;
use Studiobarg\Tag\Domain\Ports\TaggableResolverInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugGridPortInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Infrastructure\Adapters\LaravelTagEventPublisher;
use Studiobarg\Tag\Infrastructure\Adapters\NullTagContentAdapter;
use Studiobarg\Tag\Infrastructure\Adapters\NullTagSlugAdapter;
use Studiobarg\Tag\Infrastructure\Models\Concerns\HasTags;
use Studiobarg\Tag\Infrastructure\Models\TagModel;
use Studiobarg\Tag\Infrastructure\Persistence\EloquentTagQueryService;
use Tests\TestCase;

final class TagPackageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (is_dir(base_path('modules/studiobarg'))) {
            self::markTestSkipped('Isolated package fixture only.');
        }
    }

    public function test_core_has_no_other_package_or_admin_route_dependency(): void
    {
        self::assertFalse(class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleModel::class));
        self::assertFalse(interface_exists(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class));
        self::assertFalse(interface_exists(\Eventing\Contracts\EventBusInterface::class));
        self::assertFalse(Route::has('admin.tags.index'));
        self::assertInstanceOf(NullTagSlugAdapter::class, app(TagSlugPortInterface::class));
        self::assertInstanceOf(NullTagContentAdapter::class, app(TagContentPortInterface::class));
        self::assertInstanceOf(LaravelTagEventPublisher::class, app(TagEventPublisherInterface::class));
        self::assertSame(0, app(TagContentPortInterface::class)->getItemsByTagSlug('none', 'en')->total());
        self::assertFalse(app(TaggableResolverInterface::class)->isAllowed('article'));
        self::assertTrue(Schema::hasTable('tags'));
        Event::fake([TagCreated::class]);
        $id = $this->tag('Independent');
        Event::assertDispatched(TagCreated::class, static fn ($event) => $event->tagId === $id);
        self::assertTrue(TagModel::query()->whereKey($id)->exists());
    }

    public function test_registered_integer_and_uuid_models_use_one_shared_pivot_without_legacy_relations(): void
    {
        Schema::create('fixture_products', function (Blueprint $table): void { $table->id(); });
        Schema::create('fixture_services', function (Blueprint $table): void { $table->uuid('id')->primary(); });
        try {
            $resolver = app(TaggableResolverInterface::class);
            $resolver->register('product', FixtureProduct::class);
            $resolver->register('service', FixtureService::class);
            Relation::morphMap(['unrelated' => \App\Models\User::class]);
            self::assertFalse($resolver->isAllowed('unrelated'));
            $product = FixtureProduct::query()->create();
            $service = FixtureService::query()->create(['id' => (string) Str::uuid()]);
            $a = $this->tag('A');
            $b = $this->tag('B');
            $assign = app(TagAssignmentService::class);
            $assign->sync('product', $product->id, [$a, $a, $b]);
            $assign->sync('product', $product->id, [$a, $b]);
            $assign->sync('service', $service->id, [$b]);
            self::assertCount(2, $assign->ids('product', $product->id));
            self::assertSame([$b], $assign->ids('service', $service->id));
            self::assertSame(3, DB::table('taggables')->whereIn('tag_id', [$a, $b])->count());
            self::assertSame($product->id, TagModel::findOrFail($a)->taggables(FixtureProduct::class)->firstOrFail()->id);

            try {
                $assign->sync('product', $product->id, [(string) Str::uuid()]);
                self::fail('Unknown tag accepted.');
            } catch (InvalidArgumentException) {
                self::assertCount(2, $assign->ids('product', $product->id));
            }
            try {
                $assign->sync('unrelated', 1, [$a]);
                self::fail('Unregistered alias accepted.');
            } catch (InvalidArgumentException) {
                self::assertCount(2, $assign->ids('product', $product->id));
            }
            $assign->sync('product', $product->id, [$a]);
            self::assertSame([$a], $assign->ids('product', $product->id));
            app(DeleteTagHandler::class)->handle(new DeleteTagCommand($b));
            self::assertSame([], $assign->ids('service', $service->id));
            self::assertDatabaseMissing('taggables', ['tag_id' => $b]);
            $assign->sync('product', $product->id, []);
            self::assertSame([], $assign->ids('product', $product->id));
        } finally {
            Schema::dropIfExists('fixture_products');
            Schema::dropIfExists('fixture_services');
        }
    }

    public function test_grid_uses_one_bulk_adapter_call_for_current_page(): void
    {
        $id = $this->tag('Grid fixture');
        $lookup = new class implements TagSlugGridPortInterface {
            public int $calls = 0;
            public array $seen = [];
            public function getForLocale(array $tagIds, string $locale): array
            {
                $this->calls++;
                $this->seen = $tagIds;
                return array_fill_keys($tagIds, 'en/tags/test');
            }
        };
        $grid = new EloquentTagQueryService($lookup);
        $page = $grid->paginateForGrid('en', 2);
        self::assertSame(1, $lookup->calls);
        self::assertLessThanOrEqual(2, count($lookup->seen));
        self::assertSame('en/tags/test', $page->items()[0]->slug);
        self::assertGreaterThanOrEqual(1, $page->total());
        self::assertNotNull(TagModel::find($id));
    }

    private function tag(string $name): string
    {
        return app(CreateTagHandler::class)->handle(new CreateTagCommand(['en' => ['name' => $name]]));
    }
}

final class FixtureProduct extends Model implements TaggableModelInterface
{
    use HasTags;
    protected $table = 'fixture_products';
    public $timestamps = false;
    protected $guarded = [];
}

final class FixtureService extends Model implements TaggableModelInterface
{
    use HasTags;
    protected $table = 'fixture_services';
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
}
