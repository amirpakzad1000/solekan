<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Unit;

use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Domain\Events\CategoryCreated;
use Studiobarg\Category\Domain\Events\CategoryDeleted;
use Studiobarg\Category\Domain\Exceptions\CycleDetectedException;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class CategoryEntityTest extends TestCase
{
    public function test_context_normalizes_case_insensitively_and_supports_custom_contexts(): void
    {
        $blog = Context::fromString('  Blog ');
        $service = Context::fromString('SERVICE');
        $custom = Context::fromString('Product_Catalog');

        self::assertSame('blog', $blog->getValue());
        self::assertSame('service', $service->getValue());
        self::assertSame('product_catalog', $custom->getValue());
        self::assertTrue($blog->equals(Context::blog()));
    }

    public function test_context_rejects_empty_or_invalid_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Context::fromString('   ');
    }

    public function test_create_records_event_and_prevents_self_parent(): void
    {
        $category = Category::create('cat-1', Context::blog(), null, true);
        $events = $category->pullEvents();

        self::assertCount(1, $events);
        self::assertInstanceOf(CategoryCreated::class, $events[0]);
        self::assertSame([], $category->pullEvents());

        $this->expectException(CycleDetectedException::class);
        Category::create('cat-self', Context::blog(), 'cat-self', true);
    }

    public function test_change_parent_prevents_self_and_descendant_cycles_and_allows_rerooting(): void
    {
        $category = Category::reconstitute('root-1', Context::blog(), null, true);

        $category->changeParent('other-1', ['child-1', 'grandchild-1']);
        self::assertSame('other-1', $category->getParentId());

        $category->changeParent(null, ['child-1', 'grandchild-1']);
        self::assertNull($category->getParentId());

        $this->expectException(CycleDetectedException::class);
        $category->changeParent('grandchild-1', ['child-1', 'grandchild-1']);
    }

    public function test_delete_enforces_children_and_related_items_invariants(): void
    {
        $withChildren = Category::reconstitute('cat-1', Context::blog(), null, true);
        $withChildren->setChildrenCount(2);

        try {
            $withChildren->delete();
            self::fail('Expected DomainException when deleting category with children.');
        } catch (DomainException $e) {
            self::assertStringContainsString('child categories', $e->getMessage());
        }

        $withItems = Category::reconstitute('cat-2', Context::blog(), null, true);
        $withItems->setRelatedItemsCount(3);

        try {
            $withItems->delete();
            self::fail('Expected DomainException when deleting category with related items.');
        } catch (DomainException $e) {
            self::assertStringContainsString('related items', $e->getMessage());
        }

        $leaf = Category::reconstitute('cat-3', Context::blog(), null, true);
        $leaf->delete();
        $events = $leaf->pullEvents();

        self::assertCount(1, $events);
        self::assertInstanceOf(CategoryDeleted::class, $events[0]);
    }
}
