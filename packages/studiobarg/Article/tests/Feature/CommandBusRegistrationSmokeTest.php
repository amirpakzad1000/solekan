<?php

namespace Studiobarg\Article\tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Tests\TestCase;

// مهم: به جای PHPUnit TestCase

class CommandBusRegistrationSmokeTest extends TestCase
{
    #[Test]
    public function create_and_update_commands_are_registered_and_dispatchable(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $create = new CreateArticleCommand(
            title: 'تست اسموک',
            body: 'متن تست',
            bodyDelta: '{rewrewrew}',
            slug: 'smoke-article-' . uniqid(),
            excerpt: 'خلاصه تست',
            titleEn: null,
            slugEn: null,
            excerptEn: null,
            bodyDeltaEn: null,
            bodyHtmlEn: null,
            status: 'draft',
            categoryId: null,
            publishedAt: null,
            scheduledAt: null,
            isFeatured: false,
            authorId: null,
            tags: []
        );

        $created = $bus->dispatch($create);
        $this->assertNotNull($created);

        $articleId = is_array($created) ? ($created['id'] ?? null) : ($created->id ?? null);
        $this->assertNotEmpty($articleId, 'Created article id should not be empty');

        $update = new UpdateArticleCommand(
            id: (string) $articleId,
            translations: [
                'fa' => ['title' => 'تست آپدیت', 'content' => 'متن آپدیت'],
            ],
            status: 'published'
        );

        $updated = $bus->dispatch($update);
        $this->assertNotNull($updated);
    }
}
