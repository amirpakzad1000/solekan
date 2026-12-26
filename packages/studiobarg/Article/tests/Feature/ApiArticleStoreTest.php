<?php

declare(strict_types=1);

namespace Studiobarg\Article\tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ApiArticleStoreTest extends TestCase
{
    #[Test]
    public function it_rejects_requests_when_automation_token_is_not_configured_fail_closed(): void
    {
        Config::set('article.automation_token', null);

        $response = $this->postJson('/api/v1/articles', [
            'title' => 'Test Article',
            'body'  => 'Test Content',
        ], [
            'X-API-KEY' => 'some-token',
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
            'message' => 'Unauthorized: Automation token is not configured or disabled.',
        ]);
    }

    #[Test]
    public function it_rejects_requests_when_token_is_missing(): void
    {
        Config::set('article.automation_token', 'valid-secret-token-12345');

        $response = $this->postJson('/api/v1/articles', [
            'title' => 'Test Article',
            'body'  => 'Test Content',
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
            'message' => 'Unauthorized: Missing authentication token.',
        ]);
    }

    #[Test]
    public function it_rejects_requests_when_token_is_invalid(): void
    {
        Config::set('article.automation_token', 'valid-secret-token-12345');

        $response = $this->postJson('/api/v1/articles', [
            'title' => 'Test Article',
            'body'  => 'Test Content',
        ], [
            'X-API-KEY' => 'wrong-token',
        ]);

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
            'message' => 'Unauthorized: Invalid authentication token.',
        ]);
    }

    #[Test]
    public function it_returns_422_when_validation_fails(): void
    {
        $token = 'valid-secret-token-12345';
        Config::set('article.automation_token', $token);

        $response = $this->postJson('/api/v1/articles', [
            // Missing required 'title'
            'body' => 'Test Content',
        ], [
            'X-API-KEY' => $token,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['title']);
    }

    #[Test]
    public function it_creates_article_translations_tags_and_slugs_atomically_with_valid_token(): void
    {
        $token = 'valid-secret-token-12345';
        Config::set('article.automation_token', $token);

        $uniqueSlug = 'automation-test-article-' . uniqid();

        $payload = [
            'title'        => 'مقاله آزمایشی اتوماسیون',
            'slug'         => $uniqueSlug,
            'body_html'    => '<p>متن آزمایشی مقاله</p>',
            'excerpt'      => 'خلاصه آزمایشی مقاله',
            'status'       => 'published',
            'tags'         => ['تگ اتوماسیون ۱', 'تگ اتوماسیون ۲'],
            'translations' => [
                'fa' => [
                    'title'     => 'مقاله آزمایشی اتوماسیون',
                    'slug'      => $uniqueSlug,
                    'body_html' => '<p>متن فارسی مقاله</p>',
                    'excerpt'   => 'خلاصه فارسی',
                ],
                'en' => [
                    'title'     => 'Automation Test Article',
                    'slug'      => $uniqueSlug . '-en',
                    'body_html' => '<p>English test content</p>',
                    'excerpt'   => 'English excerpt',
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/articles', $payload, [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'Article created successfully.',
        ]);

        $responseData = $response->json('data');
        $articleId = $responseData['id'] ?? null;
        $this->assertNotEmpty($articleId, 'Returned article ID must not be empty');

        // Verify Article in DB
        $this->assertDatabaseHas('articles', [
            'id'     => $articleId,
            'status' => 'published',
        ]);

        // Verify Translations in DB
        $this->assertDatabaseHas('article_translations', [
            'article_id' => $articleId,
            'locale'     => 'fa',
            'title'      => 'مقاله آزمایشی اتوماسیون',
        ]);

        $this->assertDatabaseHas('article_translations', [
            'article_id' => $articleId,
            'locale'     => 'en',
            'title'      => 'Automation Test Article',
        ]);

        // Verify Central Slugs table
        $this->assertDatabaseHas('slugs', [
            'model_id' => $articleId,
            'locale'   => 'fa',
            'slug'     => $uniqueSlug,
        ]);

        $this->assertDatabaseHas('slugs', [
            'model_id' => $articleId,
            'locale'   => 'en',
            'slug'     => $uniqueSlug . '-en',
        ]);
    }
}
