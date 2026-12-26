<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Unit;

use Illuminate\Contracts\Events\Dispatcher;
use PHPUnit\Framework\TestCase;
use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Events\CategoryUpdated;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\Adapters\LaravelCategoryEventPublisher;
use Studiobarg\Category\Infrastructure\Adapters\NullCategoryMediaAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySeoAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySlugAdapter;
use Studiobarg\Category\Infrastructure\Services\DefaultCategoryBehaviorService;

final class StandaloneFallbackTest extends TestCase
{
    public function test_null_adapters_and_behavior_service_work_without_optional_packages(): void
    {
        $slugPort = new NullCategorySlugAdapter();
        self::assertFalse($slugPort->isAvailable());
        self::assertSame([], $slugPort->getActiveSlugs('cat-1'));
        self::assertNull($slugPort->findCategoryIdBySlug('test', 'en'));
        $slugPort->syncCreated('cat-1', ['en' => ['name' => 'Test']]);
        $slugPort->syncUpdated('cat-1', ['en' => ['name' => 'Test']]);
        $slugPort->deleteForCategory('cat-1');

        $seoPort = new NullCategorySeoAdapter();
        self::assertSame([], $seoPort->getSeoData('cat-1'));
        $seoPort->syncCreated('cat-1', []);
        $seoPort->syncUpdated('cat-1', []);
        $seoPort->deleteForCategory('cat-1');

        $mediaPort = new NullCategoryMediaAdapter();
        self::assertSame([], $mediaPort->getMediaForCategory('cat-1'));
        $mediaPort->deleteForCategory('cat-1');

        $behavior = new DefaultCategoryBehaviorService();
        $category = Category::reconstitute('cat-1', Context::blog(), null, true);
        self::assertTrue($behavior->canDelete($category));
        self::assertSame(0, $behavior->getRelatedItemsCount($category));
        self::assertSame([
            'context' => 'blog',
            'type' => 'blog',
            'children_count' => 0,
            'related_items_count' => 0,
        ], $behavior->getContextData($category));
    }

    public function test_laravel_event_publisher_dispatches_domain_events_without_eventing_bus(): void
    {
        $dispatched = [];
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::exactly(3))
            ->method('dispatch')
            ->willReturnCallback(function (object $event) use (&$dispatched): void {
                $dispatched[] = $event;
            });

        $publisher = new LaravelCategoryEventPublisher($dispatcher);
        $publisher->publishCreated('cat-1', Context::blog(), null, true, ['en' => ['name' => 'A']]);
        $publisher->publishUpdated('cat-1', Context::blog(), null, false, ['en' => ['name' => 'B']]);
        $publisher->publishDeleted('cat-1', Context::blog(), null, false);

        self::assertInstanceOf(CategoryCreated::class, $dispatched[0]);
        self::assertInstanceOf(CategoryUpdated::class, $dispatched[1]);
        self::assertInstanceOf(CategoryDeleted::class, $dispatched[2]);
    }
}
