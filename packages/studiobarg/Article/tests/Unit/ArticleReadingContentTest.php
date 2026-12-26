<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Unit;

use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Presentation\ViewModels\ArticleReadingContent;
use Studiobarg\Article\Presentation\Http\Support\ArticleListFilters;

final class ArticleReadingContentTest extends TestCase
{
    #[Test]
    public function it_adds_unique_anchors_to_persian_and_english_headings_without_losing_content(): void
    {
        $html = '<h2 id="existing">طراحی سایت</h2><p>متن مقاله</p>'
            . '<span id="article-section-2">تصویر</span><h3>SEO &amp; UX</h3>'
            . '<h3>SEO &amp; UX</h3><h4 id="duplicate">زیرعنوان</h4><p id="duplicate">متن دوم</p>';
        $content = ArticleReadingContent::fromHtml($html);

        self::assertCount(4, $content->headings);
        self::assertSame('existing', $content->headings[0]['id']);
        self::assertSame('طراحی سایت', $content->headings[0]['label']);
        self::assertSame('SEO & UX', $content->headings[1]['label']);
        self::assertSame(3, $content->headings[1]['level']);
        self::assertNotSame('article-section-2', $content->headings[1]['id']);
        self::assertNotSame('duplicate', $content->headings[3]['id']);
        self::assertCount(4, array_unique(array_column($content->headings, 'id')));
        self::assertStringContainsString('متن مقاله', $content->html);
        self::assertStringContainsString('متن دوم', $content->html);
        foreach ($content->headings as $heading) {
            self::assertStringContainsString('id="' . $heading['id'] . '"', $content->html);
        }
    }

    #[Test]
    public function it_leaves_short_or_empty_articles_unchanged(): void
    {
        foreach (['', '<p>Plain content</p>', '<h2>One heading</h2><p>Text</p>'] as $html) {
            $content = ArticleReadingContent::fromHtml($html);
            self::assertSame($html, $content->html);
            self::assertSame([], $content->headings);
        }
    }

    #[Test]
    public function public_search_and_archive_are_published_only_without_changing_admin_search(): void
    {
        self::assertFalse(ListArticlesQuery::search('example')->publishedOnly);
        self::assertTrue(ListArticlesQuery::publishedSearch('example')->publishedOnly);

        $archive = ListArticlesQuery::publishedArchive('2001-02-01 00:00:00', '2001-03-01 00:00:00', 12);
        self::assertTrue($archive->publishedOnly);
        self::assertSame('2001-02-01 00:00:00', $archive->publishedFrom);
        self::assertSame('2001-03-01 00:00:00', $archive->publishedUntil);
    }

    #[Test]
    public function public_input_limits_preserve_uuid_filters_and_handle_invalid_values(): void
    {
        $request = Request::create('/articles', 'GET', [
            'per_page' => '9999', 'category_id' => '123e4567-e89b-12d3-a456-426614174000', 'search' => '  0  ',
        ]);
        self::assertSame(48, ArticleListFilters::perPage($request));
        self::assertSame('123e4567-e89b-12d3-a456-426614174000', ArticleListFilters::identifier($request, 'category_id'));
        self::assertSame('0', ArticleListFilters::search($request, 'search'));

        $invalid = Request::create('/articles', 'GET', ['per_page' => ['x'], 'search' => ['x']]);
        self::assertSame(12, ArticleListFilters::perPage($invalid));
        self::assertNull(ArticleListFilters::search($invalid, 'search'));
    }
}
