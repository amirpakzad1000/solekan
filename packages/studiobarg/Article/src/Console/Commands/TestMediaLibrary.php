<?php

namespace Studiobarg\Article\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

class TestMediaLibrary extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:test-media {--article-id= : Test with specific article ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the Media Library functionality for Article';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Media Library functionality...');

        // Check if storage is properly configured
        $this->checkStorageConfiguration();

        // Test with existing article or create one
        $articleId = $this->option('article-id');

        if ($articleId) {
            $article = ArticleModel::find($articleId);
            if (!$article) {
                $this->error("Article with ID {$articleId} not found.");
                return 1;
            }
        } else {
            $article = $this->createTestArticle();
        }

        $this->info("Testing with Article: {$article->title} (ID: {$article->id})");

        // Test media collections
        $this->testMediaCollections($article);

        // Test media accessors
        $this->testMediaAccessors($article);

        // Test scopes
        $this->testScopes();

        $this->info('Media Library test completed successfully!');
        return 0;
    }

    private function checkStorageConfiguration()
    {
        $this->line('Checking storage configuration...');

        if (!Storage::disk('public')->exists('')) {
            $this->warn('Public storage disk not accessible. Run: php artisan storage:link');
        } else {
            $this->info('✓ Storage configuration is correct');
        }
    }

    private function createTestArticle()
    {
        $this->line('Creating test article...');

        $article = ArticleModel::create([
            'title' => 'Test Article for Media Library',
            'slug' => 'test-article-media-library',
            'body' => 'This is a test article for testing media library functionality.',
            'short_description' => 'Test article for media library',
            'status' => 'draft',
            'author_id' => 1,
            'category_id' => 1,
        ]);

        $this->info("✓ Created test article: {$article->title}");
        return $article;
    }

    private function testMediaCollections(ArticleModel $article)
    {
        $this->line('Testing media collections...');

        // Test initial state
        $this->assert(!$article->hasMedia(), 'Article should not have media initially');
        $this->assert(!$article->hasBanner(), 'Article should not have banner initially');
        $this->assert(!$article->hasGallery(), 'Article should not have gallery initially');
        $this->assertEquals(0, $article->gallery_count, 'Gallery count should be 0 initially');

        $this->info('✓ Media collections initial state is correct');

        // Test media collections registration
        $collections = $article->getRegisteredMediaCollections();
        $expectedCollections = ['gallery', 'banner', 'featured'];

        foreach ($expectedCollections as $collection) {
            $this->assert(
                $collections->contains('name', $collection),
                "Collection '{$collection}' should be registered"
            );
        }

        $this->info('✓ Media collections are properly registered');
    }

    private function testMediaAccessors(Article $article)
    {
        $this->line('Testing media accessors...');

        // Test accessors when no media exists
        $this->assert(
            str_contains($article->banner_url, 'default-banner.jpg'),
            'Banner URL should return default image when no banner exists'
        );

        $this->assert(
            str_contains($article->banner_thumb_url, 'default-banner-thumb.jpg'),
            'Banner thumb URL should return default image when no banner exists'
        );

        $this->assert(
            str_contains($article->featured_image_url, 'default-featured.jpg'),
            'Featured image URL should return default image when no featured image exists'
        );

        $this->assert(
            $article->gallery_images->isEmpty(),
            'Gallery images should be empty when no gallery exists'
        );

        $this->info('✓ Media accessors work correctly with no media');
    }

    private function testScopes()
    {
        $this->line('Testing query scopes...');

        // Create test articles with different statuses
        $publishedArticle = Article::create([
            'title' => 'Published Test Article',
            'slug' => 'published-test-article',
            'description' => 'Published test article',
            'type' => 'img',
            'status' => 'published',
            'author_id' => 1,
            'category_id' => 1,
        ]);

        $draftArticle = Article::create([
            'title' => 'Draft Test Article',
            'slug' => 'draft-test-article',
            'description' => 'Draft test article',
            'type' => 'img',
            'status' => 'draft',
            'author_id' => 1,
            'category_id' => 1,
        ]);

        // Test published scope
        $publishedCount = Article::published()->count();
        $this->assert($publishedCount > 0, 'Published scope should return articles');

        // Test draft scope
        $draftCount = Article::draft()->count();
        $this->assert($draftCount > 0, 'Draft scope should return articles');

        // Test type scope
        $imgCount = Article::byType('img')->count();
        $this->assert($imgCount > 0, 'Type scope should return articles');

        $this->info('✓ Query scopes work correctly');

        // Clean up test articles
        $publishedArticle->delete();
        $draftArticle->delete();
    }

    private function assert($condition, $message)
    {
        if (!$condition) {
            $this->error("✗ {$message}");
            throw new \Exception($message);
        }
        $this->info("✓ {$message}");
    }
}
