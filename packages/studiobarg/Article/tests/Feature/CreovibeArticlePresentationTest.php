<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Tests\TestCase;

final class CreovibeArticlePresentationTest extends TestCase
{
    #[Test]
    public function it_renders_a_real_article_card_and_handles_missing_slug(): void
    {
        app()->setLocale('fa');
        $viewModel = new FrontArticleViewModel(
            id: 'test-id', title: 'عنوان آزمایشی مقاله', slug: 'test-article',
            metaDescription: '', shortDescription: 'خلاصه مقاله', body: '',
            readingTime: 2, views: 10,
            publishedAtIso: '2026-01-01', publishedAtLabel: '01 Jan 2026',
            publishedAtJalali: '1404/10/11', publishedAtYear: 2026, publishedAtMonth: 1,
            cardImagePath: 'storage/articles/test.webp', heroImagePath: 'storage/articles/test.webp',
            categoryName: null, categoryRouteParam: null, authorName: null, authorId: null,
        );

        $html = view('article::front.article.partials.card', ['article' => $viewModel])->render();
        self::assertStringContainsString('blog-block denge-fade', $html);
        self::assertStringContainsString('عنوان آزمایشی مقاله', $html);
        self::assertStringContainsString('1404/10/11', $html);
        self::assertStringContainsString('storage/articles/test.webp', $html);
        self::assertNotNull($viewModel->url());
        self::assertStringContainsString((string) $viewModel->url(), $html);

        $withoutSlug = new FrontArticleViewModel(
            id: 'test-id-2', title: 'بدون اسلاگ', slug: '',
            metaDescription: '', shortDescription: '', body: '', readingTime: 0, views: 0,
            publishedAtIso: '', publishedAtLabel: '', publishedAtJalali: '', publishedAtYear: 0, publishedAtMonth: 0,
            cardImagePath: '', heroImagePath: '',
            categoryName: null, categoryRouteParam: null, authorName: null, authorId: null,
        );
        $html = view('article::front.article.partials.card', ['article' => $withoutSlug])->render();
        self::assertStringContainsString('بدون اسلاگ', $html);
        self::assertStringNotContainsString('href=', $html);
    }

    #[Test]
    public function it_renders_the_detail_and_index_using_creovibe(): void
    {
        $this->withoutVite();
        $slug = 'creovibe-article-' . uniqid();
        $title = 'مقاله آزمایشی ' . $slug;
        $body = '<p>محتوای واقعی آزمایشی مقاله</p>';

        app(CommandBusInterface::class)->dispatch(new CreateArticleCommand(
            title: $title, body: $body, slug: $slug, status: 'published', tags: [],
            translations: [
                'fa' => ['title' => $title, 'slug' => $slug, 'body_html' => $body, 'excerpt' => 'خلاصه'],
            ],
        ));

        $this->get('/fa/articles/' . $slug)
            ->assertOk()
            ->assertSee('blog-details__left', false)
            ->assertSee('sidebar__search-form', false)
            ->assertSee('article-body-content', false)
            ->assertSee($title)
            ->assertSee('محتوای واقعی آزمایشی مقاله');

        $this->get('/fa/articles?search=' . urlencode($slug))
            ->assertOk()
            ->assertSee('blog-section denge-fade', false)
            ->assertSee('blog-block denge-fade', false)
            ->assertSee($title);
    }
}
