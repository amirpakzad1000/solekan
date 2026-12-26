<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Tests\TestCase;

final class ArticleEnhancementV1Test extends TestCase
{
    #[Test]
    public function public_search_archive_and_cache_never_mix_drafts_with_published_articles(): void
    {
        $this->withoutVite();
        app()->setLocale('fa');
        $token = 'article-v1-' . uniqid();
        $published = $token . '-published';
        $draft = $token . '-draft';
        $outside = $token . '-outside';
        $pending = $token . '-pending-translation';
        $this->createArticle($published, 'published', '2001-02-15 12:00:00');
        // A draft with a past timestamp must still be excluded.
        $this->createArticle($draft, 'draft', '2001-02-16 12:00:00');
        $this->createArticle($outside, 'published', '2001-03-01 00:00:00');
        $this->createArticle($pending, 'published', '2001-02-17 12:00:00', 'needs_review');

        $from = '2001-02-01 00:00:00';
        $until = '2001-03-01 00:00:00';
        $readModel = app(ArticleReadModelInterface::class);
        $adminQuery = new ListArticlesQuery(perPage: 48, publishedFrom: $from, publishedUntil: $until);
        $adminTitles = collect($readModel->list($adminQuery, 'fa')->getItems())->pluck('title')->all();
        self::assertContains($draft, $adminTitles);

        $publicQuery = ListArticlesQuery::publishedArchive($from, $until, 48);
        $publicTitles = collect($readModel->list($publicQuery, 'fa')->getItems())->pluck('title')->all();
        self::assertContains($published, $publicTitles);
        self::assertNotContains($draft, $publicTitles);
        self::assertNotContains($outside, $publicTitles);
        self::assertNotContains($pending, $publicTitles);

        foreach (['/fa/articles?search=', '/fa/articles/search?q='] as $path) {
            $this->get($path . urlencode($token))->assertOk()->assertSee($published)->assertDontSee($draft)->assertDontSee($pending);
        }
        $this->get('/fa/articles/archive/2001/2?per_page=48')
            ->assertOk()->assertSee($published)->assertDontSee($draft)->assertDontSee($outside)->assertDontSee($pending);
        $this->get('/fa/articles/archive/2001/13')->assertNotFound();
        $this->get('/fa/articles/' . $pending)->assertNotFound();
        $this->get('/fa/articles/' . $published)
            ->assertOk()
            ->assertSee('article-toc', false)
            ->assertSee('article-reading-progress', false)
            ->assertSee('article-section-1', false)
            ->assertSee('Article heading one')
            ->assertSee('Article heading two');
    }

    private function createArticle(string $slug, string $status, string $publishedAt, string $translationStatus = 'ready'): void
    {
        $body = '<h2>Article heading one</h2><p>Content</p><h3>Article heading two</h3><p>Second section</p>';
        app(CommandBusInterface::class)->dispatch(new CreateArticleCommand(
            title: $slug,
            body: $body,
            slug: $slug,
            status: $status,
            publishedAt: $publishedAt,
            tags: [],
            translations: [
                'fa' => [
                    'title' => $slug, 'slug' => $slug, 'body_html' => $body,
                    'excerpt' => 'Article excerpt', 'translation_status' => $translationStatus,
                ],
            ],
        ));
    }
}
