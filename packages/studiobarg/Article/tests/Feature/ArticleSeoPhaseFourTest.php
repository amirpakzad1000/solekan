<?php

declare(strict_types=1);

namespace Studiobarg\Article\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery;
use Studiobarg\Article\Presentation\Support\ArticlePageSeo;
use Studiobarg\Seo\Application\DTOs\ContentSeoState;
use Studiobarg\Seo\Infrastructure\Services\SeoRenderer;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;
use Tests\TestCase;

final class ArticleSeoPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://studiobarg.test', 'seo.sitemap.auto_regenerate.enabled' => false, 'article.cache.enabled' => false]);
        Storage::fake('public');
        $this->withoutVite();
    }

    private function article(string $key, array $attributes = [], string $englishStatus = 'ready'): ArticleModel
    {
        $article = ArticleModel::factory()->create($attributes + [
            'status' => 'published', 'published_at' => now()->subDays(5),
        ]);
        foreach (['fa', 'en'] as $locale) {
            DB::table('article_translations')->insert([
                'id' => (string) Str::uuid(), 'article_id' => $article->id, 'locale' => $locale,
                'title' => 'Article ' . $key . ' ' . $locale, 'body_html' => '<p>Article body</p>',
                'translation_status' => $locale === 'fa' ? 'ready' : $englishStatus,
                'translation_provider' => 'manual', 'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(2),
            ]);
            DB::table('slugs')->insert([
                'id' => (string) Str::uuid(), 'model_type' => ArticleModel::class, 'model_id' => $article->id,
                'locale' => $locale, 'slug' => $key . '-' . $locale, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        return $article;
    }

    public function test_detail_head_has_strict_localized_canonical_hreflang_and_schema(): void
    {
        $article = $this->article('head');
        $pageSeo = app(ArticlePageSeo::class)->detail($article, 'fa');
        $head = app(SeoRenderer::class)->render($article, ['pageSeo' => $pageSeo]);

        $this->assertSame(1, substr_count($head, '<title>'));
        $this->assertSame(1, substr_count($head, 'rel="canonical"'));
        $this->assertStringContainsString('https://studiobarg.test/fa/articles/head-fa', $head);
        $this->assertStringContainsString('hreflang="en" href="https://studiobarg.test/en/articles/head-en"', $head);
        $this->assertStringContainsString('"@type":"BlogPosting"', $head);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $head);
        $response = $this->get('/fa/articles/head-fa');
        $response->assertOk();
        $this->assertMatchesRegularExpression('#<head>[\\s\\S]*?</head>#', $response->getContent());
        preg_match('#<head>[\\s\\S]*?</head>#', $response->getContent(), $matches);
        $this->assertSame(1, substr_count($matches[0], 'rel="canonical"'));
        $this->assertSame(1, substr_count($matches[0], '<title>'));

        DB::table('article_translations')->where('article_id', $article->id)->where('locale', 'en')
            ->update(['translation_status' => 'needs_review']);
        $meta = app(ArticlePageSeo::class)->detail($article->fresh(), 'fa');
        $this->assertNotContains('en', array_column($meta->hreflangAlternates, 'lang'));
    }

    public function test_sitemap_uses_active_localized_slugs_and_content_eligibility(): void
    {
        $article = $this->article('public');
        $this->article('draft', ['status' => 'draft']);
        $this->article('future', ['published_at' => now()->addDay()]);
        $this->article('scheduled', ['scheduled_at' => now()->addDay()]);
        $this->article('pending', [], 'needs_review');
        $manual = $this->article('manual');
        $manual->saveArticleSeo(['en' => ['canonical' => 'https://studiobarg.test/fa/articles/manual-fa']]);
        $hidden = $this->article('hidden');
        $hidden->saveArticleSeo(['en' => ['robots' => 'noindex,follow']]);
        $missing = $this->article('missing');
        DB::table('slugs')->where('model_id', $missing->id)->where('locale', 'en')->delete();

        $state = app(ArticleSeoStateQuery::class)->forArticle($article, false)['en'];
        $article->update(['views' => $article->views + 1]);
        $this->assertSame($state->lastModified, app(ArticleSeoStateQuery::class)->forArticle($article->fresh(), false)['en']->lastModified);

        $generator = app(SitemapGenerator::class);
        $generator->generateSitemapForContext('article');
        $xml = Storage::disk('public')->get('sitemaps/sitemap-article.xml');
        $this->assertStringContainsString('/fa/articles/public-fa', $xml);
        $this->assertStringContainsString('/en/articles/public-en', $xml);
        $this->assertStringContainsString('/fa/articles/pending-fa', $xml);
        foreach (['draft-', 'future-', 'scheduled-', 'pending-en', 'manual-en', 'hidden-en', 'missing-en'] as $excluded) {
            $this->assertStringNotContainsString($excluded, $xml);
        }
        $generator->generateLocaleSitemap('en');
        $english = Storage::disk('public')->get('sitemaps/sitemap-en.xml');
        $this->assertStringContainsString('/en/articles/public-en', $english);
        $this->assertStringNotContainsString('/fa/articles/public-fa', $english);
        $this->assertStringNotContainsString('/en/articles/pending-en', $english);
    }

    public function test_listing_pagination_and_noindex_policy(): void
    {
        $this->article('list');
        $seo = app(ArticlePageSeo::class);
        $page = new LengthAwarePaginator(['item'], 25, 12, 2);
        $meta = $seo->listing('index', 'en', $page, 'articles.index');
        $this->assertSame('index,follow', $meta->robots);
        $this->assertStringContainsString('page=2', $meta->canonicalUrl);
        $this->assertSame([], $meta->hreflangAlternates);
        $filtered = $seo->listing('index', 'en', $page, 'articles.index', ['search' => 'test'], filtered: true);
        $this->assertSame('noindex,follow', $filtered->robots);
        $empty = $seo->listing('index', 'en', new LengthAwarePaginator([], 0, 12, 1), 'articles.index');
        $this->assertSame('noindex,follow', $empty->robots);
        $this->assertFalse(ContentSeoState::sameUrl('https://studiobarg.test/fa/articles/a', 'https://studiobarg.test/en/articles/a'));
    }

    public function test_canonical_can_be_cleared_independently_per_locale(): void
    {
        $article = $this->article('override');
        $article->saveArticleSeo([
            'fa' => ['canonical' => 'https://studiobarg.test/fa/articles/another-fa', 'robots' => 'noindex,follow'],
            'en' => ['canonical' => 'https://studiobarg.test/en/articles/another-en', 'robots' => 'index,follow'],
        ]);
        $article->saveArticleSeo(['en' => ['canonical' => null]]);
        $states = app(ArticleSeoStateQuery::class)->forArticle($article->fresh(), false);
        $this->assertSame('https://studiobarg.test/fa/articles/another-fa', $states['fa']->canonicalUrl);
        $this->assertSame('https://studiobarg.test/en/articles/override-en', $states['en']->canonicalUrl);
        $this->assertTrue($states['en']->shouldIncludeInSitemap());
        $this->assertFalse($states['fa']->shouldIncludeInSitemap());
    }
}
