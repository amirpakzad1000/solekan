<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Resources\seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class SeoSeeder extends Seeder
{
    public function run(): void
    {
        // Example seed data - adjust as needed
        // Note: seoable_id should reference an actual page/model ID if exists
        EloquentSeoMeta::firstOrCreate(
            [
                'model_type' => 'page',
                'slug' => 'home',
                'locale' => 'fa',
            ],
            [
                'id' => (string) Str::uuid(),
                'model_id' => (string) Str::uuid(), // This should be actual page ID if exists
                'context' => 'page',
                'meta_title' => 'Home Page - Beauty Products',
                'meta_description' => 'Discover our premium collection of beauty products and cosmetics.',
                'meta_keywords' => ['beauty', 'cosmetics', 'makeup'],
                'robots' => 'index,follow',
                'sitemap_priority' => 1.0,
                'sitemap_changefreq' => 'daily',
                'is_active' => true,
            ]
        );
    }
}

