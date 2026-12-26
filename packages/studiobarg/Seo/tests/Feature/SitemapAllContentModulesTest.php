<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;
use Tests\TestCase;

final class SitemapAllContentModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_all_content_modules_registered_in_sitemap_registry(): void
    {
        $registry = $this->app->make(SitemapContextRegistry::class);

        $this->assertTrue($registry->has('article'), 'Article context must be registered in sitemap registry');
        $this->assertTrue($registry->has('portfolio'), 'Portfolio context must be registered in sitemap registry');
        $this->assertTrue($registry->has('service'), 'Service context must be registered in sitemap registry');
        $this->assertTrue($registry->has('page'), 'Page context must be registered in sitemap registry');
    }

    public function test_sitemap_generates_canonical_urls_for_all_content_modules(): void
    {
        $articleId = (string) Str::uuid();
        $portfolioId = (string) Str::uuid();
        $serviceId = (string) Str::uuid();
        $pageId = (string) Str::uuid();

        // 1. Article slugs and SEO
        $article = \Studiobarg\Article\Infrastructure\Models\ArticleModel::factory()->create([
            'id' => $articleId,
            'status' => 'published',
            'published_at' => now(),
        ]);

        DB::table('article_translations')->updateOrInsert(
            ['article_id' => $articleId, 'locale' => 'fa'],
            ['id' => (string) Str::uuid(), 'title' => 'Sample Article FA', 'body_html' => '<p>Article body</p>',
                'translation_status' => 'ready', 'translation_provider' => 'manual', 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(),
            'model_type' => 'article',
            'model_id' => $articleId,
            'slug' => 'sample-article-fa',
            'locale' => 'fa',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => $articleId,
            'model_type' => \Studiobarg\Article\Infrastructure\Models\ArticleModel::class,
            'locale' => 'fa',
            'context' => 'article',
            'slug' => 'sample-article-fa',
            'meta_title' => 'Sample Article FA',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        // 2. Portfolio slugs and SEO
        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(),
            'model_type' => 'portfolio',
            'model_id' => $portfolioId,
            'slug' => 'sample-portfolio-fa',
            'locale' => 'fa',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => $portfolioId,
            'model_type' => 'portfolio',
            'locale' => 'fa',
            'context' => 'portfolio',
            'slug' => 'sample-portfolio-fa',
            'meta_title' => 'Sample Portfolio FA',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        // 3. Service slugs and SEO
        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(),
            'model_type' => 'service',
            'model_id' => $serviceId,
            'slug' => 'sample-service-fa',
            'locale' => 'fa',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => $serviceId,
            'model_type' => 'service',
            'locale' => 'fa',
            'context' => 'service',
            'slug' => 'sample-service-fa',
            'meta_title' => 'Sample Service FA',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        // 4. Page slugs and SEO
        DB::table('slugs')->insert([
            'id' => (string) Str::uuid(),
            'model_type' => 'page',
            'model_id' => $pageId,
            'slug' => 'about-us',
            'locale' => 'fa',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        EloquentSeoMeta::create([
            'id' => (string) Str::uuid(),
            'model_id' => $pageId,
            'model_type' => 'page',
            'locale' => 'fa',
            'context' => 'page',
            'slug' => 'about-us',
            'meta_title' => 'About Us',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        $generator = $this->app->make(SitemapGenerator::class);
        $sitemapUrl = $generator->generateLocaleSitemap('fa', true);

        $this->assertNotNull($sitemapUrl);
        $xml = Storage::disk('public')->get('sitemaps/sitemap-fa.xml');

        $this->assertNotNull($xml);
        $this->assertStringContainsString('/fa/articles/sample-article-fa', $xml);
        $this->assertStringContainsString('/fa/portfolios/sample-portfolio-fa', $xml);
        $this->assertStringContainsString('/fa/services/sample-service-fa', $xml);
        $this->assertStringContainsString('/fa/about-us', $xml);
    }
}
