<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Standalone;

use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Application\Handlers\CreateCategoryHandler;
use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Application\Handlers\CreateTagHandler;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Infrastructure\Adapters\NullTagSlugAdapter;
use Studiobarg\Tag\Infrastructure\Adapters\SlugModuleTagSlugAdapter;
use Studiobarg\Tag\Infrastructure\Persistence\EloquentTagQueryService;
use Tests\TestCase;

final class TaxonomyCompositionTest extends TestCase
{
    public function test_category_and_tag_are_separate_and_optional_slugs_are_bulk_resolved(): void
    {
        if (is_dir(base_path('modules/studiobarg'))) {
            self::markTestSkipped('Isolated package fixture only.');
        }
        $registry = app(CategoryContextRegistryInterface::class);
        $registry->register('products', 'Products');
        $category = app(CreateCategoryHandler::class)->handle(new CreateCategoryCommand(
            Context::fromString('products'), null, true, ['en' => ['name' => 'Hardware']]
        ));
        $name = 'Portable Tag ' . (class_exists(\Studiobarg\Slug\Infrastructure\Models\SlugModel::class) ? 'slug' : 'core');
        $tag = app(CreateTagHandler::class)->handle(new CreateTagCommand(['en' => ['name' => $name]]));
        $this->assertDatabaseHas('categories', ['id' => $category]);
        $this->assertDatabaseHas('tags', ['id' => $tag]);
        self::assertNotSame($tag, $category);
        $slug = app(TagSlugPortInterface::class);
        $grid = app(EloquentTagQueryService::class)->getTagsForGrid('en')->firstWhere('id', $tag);
        self::assertNotNull($grid);
        if (class_exists(\Studiobarg\Slug\Infrastructure\Models\SlugModel::class)) {
            self::assertInstanceOf(SlugModuleTagSlugAdapter::class, $slug);
            self::assertSame('en/tags/portable-tag-slug', $slug->getActiveSlugs($tag)['en']);
            self::assertSame('en/tags/portable-tag-slug', $grid->slug);
        } else {
            self::assertInstanceOf(NullTagSlugAdapter::class, $slug);
            self::assertNull($grid->slug);
        }
    }
}
