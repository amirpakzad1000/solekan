<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Providers\ArticleServiceProvider;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;
use Tests\TestCase;

/**
 * sitemap-en.xml must list article URLs using article_translations.slug (locale=en),
 * not seo_meta.slug (base slug). Ensures EN sitemap matches canonical EN article URLs.
 */
final class SitemapEnglishArticleSlugTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_SLUG = 'fa-slug';
    private const EN_SLUG = 'en-slug';

    protected function setUp(): void
    {
        parent::setUp();
        config(['seo.sitemap.auto_regenerate.enabled' => false]);
        config(['article.cache.enabled' => false]);
        $this->app->register(ArticleServiceProvider::class);
    }

    public function test_sitemap_en_xml_uses_article_translations_slug_for_articles(): void
    {
        if (!Schema::hasTable('article_translations')) {
            $this->markTestSkipped('article_translations table not present');
        }
        if (!Schema::hasTable('articles')) {
            $this->markTestSkipped('articles table not present');
        }

        $article = ArticleModel::factory()->create([
            'status' => 'published',
            'published_at' => now(),
        ]);

        DB::table('article_translations')->insert([
            'id' => Uuid::uuid4()->toString(),
            'article_id' => $article->id,
            'locale' => 'fa',
            'title' => 'عنوان فارسی',
            'body_html' => '<p>متن فارسی</p>',
            'translation_status' => 'ready',
            'translation_provider' => 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        EloquentSeoMeta::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'model_id' => (string) $article->id,
            'model_type' => ArticleModel::class,
            'locale' => 'fa',
            'context' => 'article',
            'slug' => self::BASE_SLUG,
            'meta_title' => 'Test',
            'robots' => 'index,follow',
            'is_active' => true,
        ]);

        DB::table('article_translations')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'article_id' => $article->id,
            'locale' => 'en',
            'title' => 'English Title',
            'excerpt' => null,
            'body_html' => '<p>Body</p>',
            'body_delta' => null,
            'translation_status' => 'ready',
            'translation_provider' => 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('slugs')) {
            DB::table('slugs')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'model_type' => ArticleModel::class,
                'model_id' => (string) $article->id,
                'locale' => 'en',
                'slug' => self::EN_SLUG,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $generator = $this->app->make(SitemapGenerator::class);
        $generator->generateLocaleSitemap('en', true);

        $xml = Storage::disk('public')->get('sitemaps/sitemap-en.xml');
        $this->assertNotEmpty($xml, 'sitemap-en.xml should be generated');
        $this->assertStringContainsString(
            '/en/articles/' . self::EN_SLUG,
            $xml,
            'EN sitemap must use article_translations.slug (en-slug) in article URL'
        );
        $this->assertStringNotContainsString(
            '/en/articles/' . self::BASE_SLUG,
            $xml,
            'EN sitemap must not use base (seo_meta) slug for articles'
        );
    }
}
