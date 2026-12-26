<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Tag\Application\Commands\CreateTagCommand;
use Studiobarg\Tag\Application\Commands\DeleteTagCommand;
use Studiobarg\Tag\Application\Commands\UpdateTagCommand;
use Studiobarg\Tag\Application\Handlers\CreateTagHandler;
use Studiobarg\Tag\Application\Handlers\DeleteTagHandler;
use Studiobarg\Tag\Application\Handlers\UpdateTagHandler;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Persistence\EloquentTagQueryService;
use Tests\TestCase;

final class TagManagementTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_a_tag_via_handler_and_saves_translations(): void
    {
        $handler = $this->app->make(CreateTagHandler::class);

        $name = 'تگ تستی فیچر ' . uniqid();
        $command = new CreateTagCommand([
            'fa' => ['name' => $name, 'description' => 'توضیحات تست'],
            'en' => ['name' => 'Feature Test Tag', 'description' => 'Test Desc'],
        ]);

        $tagId = $handler->handle($command);

        $this->assertNotEmpty($tagId);
        $this->assertTrue(Str::isUuid($tagId));

        if (Schema::hasTable('tags')) {
            $this->assertTrue(DB::table('tags')->where('id', $tagId)->exists());
        }

        if (Schema::hasTable('tag_translations')) {
            $faRow = DB::table('tag_translations')->where('tag_id', $tagId)->where('locale', 'fa')->first();
            $this->assertNotNull($faRow);
            $this->assertEquals($name, $faRow->name);
        }
    }

    #[Test]
    public function it_updates_tag_translations_via_handler(): void
    {
        $repository = $this->app->make(TagRepositoryInterface::class);
        $createHandler = $this->app->make(CreateTagHandler::class);
        $updateHandler = $this->app->make(UpdateTagHandler::class);

        $tagId = $createHandler->handle(new CreateTagCommand([
            'fa' => ['name' => 'نام اولیه'],
        ]));

        $updatedName = 'نام به‌روزشده ' . uniqid();
        $updateHandler->handle(new UpdateTagCommand($tagId, [
            'fa' => ['name' => $updatedName],
            'en' => ['name' => 'Updated Name'],
        ]));

        $entity = $repository->findById($tagId);
        $this->assertNotNull($entity);
        $this->assertEquals($updatedName, $entity->getTranslations()['fa']->name);
        $this->assertEquals('Updated Name', $entity->getTranslations()['en']->name);
    }

    #[Test]
    public function it_deletes_a_tag_via_handler(): void
    {
        $repository = $this->app->make(TagRepositoryInterface::class);
        $createHandler = $this->app->make(CreateTagHandler::class);
        $deleteHandler = $this->app->make(DeleteTagHandler::class);

        $tagId = $createHandler->handle(new CreateTagCommand([
            'fa' => ['name' => 'تگ برای حذف'],
        ]));

        $deleteHandler->handle(new DeleteTagCommand($tagId));

        $entity = $repository->findById($tagId);
        $this->assertNull($entity);
    }

    #[Test]
    public function it_queries_tags_for_grid(): void
    {
        $repository = $this->app->make(TagRepositoryInterface::class);
        $publisher = $this->app->make(TagEventPublisherInterface::class);
        $slugPort = $this->app->make(TagSlugPortInterface::class);
        $createHandler = new CreateTagHandler($repository, $publisher, $slugPort);

        $name = 'تگ گرید ' . uniqid();
        $createHandler->handle(new CreateTagCommand([
            'fa' => ['name' => $name],
        ]));

        $queryService = new EloquentTagQueryService();
        $grid = $queryService->getTagsForGrid('fa');

        $this->assertNotEmpty($grid);
        $this->assertTrue($grid->contains(fn ($item) => $item->name === $name));
    }

    #[Test]
    public function it_formats_bilingual_label_in_grid(): void
    {
        $repository = $this->app->make(TagRepositoryInterface::class);
        $publisher = $this->app->make(TagEventPublisherInterface::class);
        $slugPort = $this->app->make(TagSlugPortInterface::class);
        $createHandler = new CreateTagHandler($repository, $publisher, $slugPort);

        $nameFa = 'تگ دو زبانه ' . uniqid();
        $nameEn = 'Bilingual Tag ' . uniqid();
        $createHandler->handle(new CreateTagCommand([
            'fa' => ['name' => $nameFa],
            'en' => ['name' => $nameEn],
        ]));

        $queryService = new EloquentTagQueryService();
        $grid = $queryService->getTagsForGrid('fa');

        $expectedLabel = "{$nameFa} ({$nameEn})";
        $this->assertTrue($grid->contains(fn ($item) => $item->name === $expectedLabel));
    }
}
