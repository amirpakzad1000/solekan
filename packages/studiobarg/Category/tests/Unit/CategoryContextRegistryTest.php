<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Category\Infrastructure\Registries\ConfigCategoryContextRegistry;

final class CategoryContextRegistryTest extends TestCase
{
    public function test_registry_normalizes_keys_and_supports_open_closed_registration(): void
    {
        $registry = new ConfigCategoryContextRegistry([
            'Blog' => 'Blog Posts',
        ]);

        self::assertTrue($registry->has('blog'));
        self::assertTrue($registry->has(' BLOG '));
        self::assertSame('Blog Posts', $registry->getLabel('BLOG'));

        $registry->register('Product', 'Products');

        self::assertTrue($registry->has('product'));
        self::assertSame(['blog', 'product'], $registry->keys());
        self::assertSame([
            'blog' => 'Blog Posts',
            'product' => 'Products',
        ], $registry->all());
    }
}
