<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;
use Tests\TestCase;

final class TagCacheManagerTest extends TestCase
{
    #[Test]
    public function it_remembers_and_caches_values_safely_on_any_cache_driver(): void
    {
        $manager = new TagCacheManager();
        $key = 'test_key_' . uniqid();

        $calls = 0;
        $callback = function () use (&$calls) {
            $calls++;
            return 'cached_data';
        };

        $val1 = $manager->remember($key, 60, $callback);
        $val2 = $manager->remember($key, 60, $callback);

        $this->assertEquals('cached_data', $val1);
        $this->assertEquals('cached_data', $val2);
        $this->assertEquals(1, $calls, 'Callback should only be called once when cached');
    }

    #[Test]
    public function it_invalidates_tag_cache_across_dynamic_supported_locales(): void
    {
        Config::set('locale.supported', ['fa', 'en', 'ar']);

        $manager = new TagCacheManager();
        $tagId = 'tag-' . uniqid();
        $slug = 'slug-' . uniqid();

        Cache::put("tag.{$tagId}", 'data', 60);
        Cache::put("tag.fa.{$tagId}", 'data_fa', 60);
        Cache::put("tag.en.{$tagId}", 'data_en', 60);
        Cache::put("tag.ar.{$tagId}", 'data_ar', 60);
        Cache::put("tag.slug.{$slug}", 'data_slug', 60);

        $manager->invalidateTag($tagId, [$slug]);

        $this->assertNull(Cache::get("tag.{$tagId}"));
        $this->assertNull(Cache::get("tag.fa.{$tagId}"));
        $this->assertNull(Cache::get("tag.en.{$tagId}"));
        $this->assertNull(Cache::get("tag.ar.{$tagId}"));
        $this->assertNull(Cache::get("tag.slug.{$slug}"));
    }

    #[Test]
    public function it_supports_non_taggable_stores_without_bad_method_call(): void
    {
        $manager = new TagCacheManager();

        $supports = $manager->supportsTags();
        $this->assertIsBool($supports);

        $vBefore = $manager->getGlobalVersion();
        $manager->invalidateLists();
        $vAfter = $manager->getGlobalVersion();

        if (!$supports) {
            $this->assertGreaterThanOrEqual($vBefore, $vAfter);
        }
    }
}
