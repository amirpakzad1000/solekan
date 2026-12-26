<?php

declare(strict_types=1);

namespace Studiobarg\Category\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Studiobarg\Category\Application\IntegrationEvents\CategoryCreatedIntegration;
use Studiobarg\Category\Application\IntegrationEvents\CategoryDeletedIntegration;
use Studiobarg\Category\Application\IntegrationEvents\CategoryUpdatedIntegration;
use Studiobarg\Category\Application\Listeners\HandleCategoryCreatedSlug;
use Studiobarg\Category\Application\Listeners\HandleCategoryDeletedSlug;
use Studiobarg\Category\Application\Listeners\HandleCategoryUpdatedSlug;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Tests\TestCase;

final class CategorySlugLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_slug_update_preserves_301_history_and_delete_cleans_up_orphans(): void
    {
        $categoryId = (string) Str::uuid();
        $context = Context::fromString('Blog');

        $this->app->make(HandleCategoryCreatedSlug::class)->handle(new CategoryCreatedIntegration(
            categoryId: $categoryId,
            context: $context,
            parentId: null,
            isActive: true,
            translations: [
                'en' => ['name' => 'Initial Category', 'slug' => 'initial-category'],
            ],
        ));

        $this->assertDatabaseHas('slugs', [
            'model_type' => 'category',
            'model_id' => $categoryId,
            'locale' => 'en',
            'slug' => 'en/categories/initial-category',
            'status' => 'active',
        ]);

        // Update passes empty oldTranslations; DB state must still drive 301 history
        $this->app->make(HandleCategoryUpdatedSlug::class)->handle(new CategoryUpdatedIntegration(
            categoryId: $categoryId,
            context: $context,
            parentId: null,
            isActive: true,
            translations: [
                'en' => ['name' => 'Renamed Category', 'slug' => 'renamed-category'],
            ],
        ));

        $this->assertDatabaseHas('slugs', [
            'model_type' => 'category',
            'model_id' => $categoryId,
            'locale' => 'en',
            'slug' => 'en/categories/renamed-category',
        ]);

        $this->assertDatabaseHas('slug_histories', [
            'model_type' => 'category',
            'model_id' => $categoryId,
            'old_slug' => 'en/categories/initial-category',
            'new_slug' => 'en/categories/renamed-category',
        ]);

        /** @var SlugServiceInterface $slugService */
        $slugService = $this->app->make(SlugServiceInterface::class);
        self::assertSame('en/categories/renamed-category', $slugService->resolveRedirect('en/categories/initial-category'));

        // Delete must remove orphan slugs so they don't block future reuse
        $this->app->make(HandleCategoryDeletedSlug::class)->handle(new CategoryDeletedIntegration(
            categoryId: $categoryId,
            context: $context,
            parentId: null,
            isActive: true,
            translations: ['en' => ['name' => 'Renamed Category']],
        ));

        $this->assertDatabaseMissing('slugs', [
            'model_type' => 'category',
            'model_id' => $categoryId,
        ]);
    }
}
