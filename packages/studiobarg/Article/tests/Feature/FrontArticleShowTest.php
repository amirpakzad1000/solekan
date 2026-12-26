<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Tests\TestCase;

final class FrontArticleShowTest extends TestCase
{
    #[Test]
    public function it_renders_article_show_page_without_type_error(): void
    {
        /** @var CommandBusInterface $bus */
        $bus = app(CommandBusInterface::class);

        $uniqueSlug = 'front-test-slug-' . uniqid();

        $create = new CreateArticleCommand(
            title: 'مقاله فرانت تست',
            body: '<p>محتوای تست برای صفحه مقاله فرانت</p>',
            slug: $uniqueSlug,
            status: 'published',
            tags: [],
            translations: [
                'fa' => [
                    'title'     => 'مقاله فرانت تست',
                    'slug'      => $uniqueSlug,
                    'body_html' => '<p>محتوای تست برای صفحه مقاله فرانت</p>',
                    'excerpt'   => 'خلاصه تست',
                ],
            ],
        );

        $article = $bus->dispatch($create);
        $articleId = is_array($article) ? $article['id'] : $article->id;

        $response = $this->get("/fa/articles/{$uniqueSlug}");

        if ($response->exception) {
            fwrite(STDERR, "\nException: " . get_class($response->exception) . ': ' . $response->exception->getMessage() . "\n" . $response->exception->getTraceAsString() . "\n");
        }

        // Must not be 500 (TypeError)
        $this->assertNotEquals(500, $response->getStatusCode(), 'Front article show should not throw 500 TypeError');
    }
}
