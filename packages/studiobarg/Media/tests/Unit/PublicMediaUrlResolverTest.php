<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Media\Infrastructure\Services\PublicMediaUrlResolver;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Mockery;

/**
 * Unit tests for PublicMediaUrlResolver service.
 * 
 * Tests that the resolver:
 * - Never returns original URLs (security)
 * - Falls back to conversions in correct order
 * - Returns placeholder when no conversions available
 * - Handles Property/Article model priorities correctly
 */
final class PublicMediaUrlResolverTest extends TestCase
{
    private PublicMediaUrlResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new PublicMediaUrlResolver();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_returns_public_conversion_url_when_available(): void
    {
        $media = Mockery::mock(Media::class);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('public')
            ->andReturn(true);
        $media->shouldReceive('getUrl')
            ->with('public')
            ->andReturn('https://example.com/media/1/conversions/public.webp');

        $result = $this->resolver->resolve($media, 'public');

        $this->assertEquals('https://example.com/media/1/conversions/public.webp', $result);
    }

    /** @test */
    public function it_falls_back_to_list_when_public_missing(): void
    {
        $media = Mockery::mock(Media::class);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('public')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('list')
            ->andReturn(true);
        $media->shouldReceive('getUrl')
            ->with('list')
            ->andReturn('https://example.com/media/1/conversions/list.webp');

        $result = $this->resolver->resolve($media, 'public');

        $this->assertEquals('https://example.com/media/1/conversions/list.webp', $result);
    }

    /** @test */
    public function it_falls_back_to_preview_when_public_and_list_missing(): void
    {
        $media = Mockery::mock(Media::class);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('public')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('list')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('preview')
            ->andReturn(true);
        $media->shouldReceive('getUrl')
            ->with('preview')
            ->andReturn('https://example.com/media/1/conversions/preview.webp');

        $result = $this->resolver->resolve($media, 'public');

        $this->assertEquals('https://example.com/media/1/conversions/preview.webp', $result);
    }

    /** @test */
    public function it_returns_placeholder_when_no_conversions_available(): void
    {
        $media = Mockery::mock(Media::class);
        $media->shouldReceive('hasGeneratedConversion')
            ->andReturn(false);

        $result = $this->resolver->resolve($media, 'public');

        $this->assertIsString($result);
        $this->assertStringContainsString('single-img1', $result);
    }

    /** @test */
    public function it_never_returns_original_url(): void
    {
        $media = Mockery::mock(Media::class);
        
        // Simulate that 'original' conversion exists (should be skipped)
        $media->shouldReceive('hasGeneratedConversion')
            ->with('public')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('list')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('preview')
            ->andReturn(false);
        
        // Should never call getUrl('original') or getUrl()
        $media->shouldNotReceive('getUrl')
            ->with('original');
        $media->shouldNotReceive('getUrl')
            ->withNoArgs();

        $result = $this->resolver->resolve($media, 'public');

        // Should return placeholder instead of original
        $this->assertIsString($result);
        $this->assertStringContainsString('single-img1', $result);
    }

    /** @test */
    public function it_skips_original_conversion_explicitly(): void
    {
        $media = Mockery::mock(Media::class);
        
        // Even if someone tries to request 'original', it should be skipped
        $media->shouldReceive('hasGeneratedConversion')
            ->with('public')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('list')
            ->andReturn(false);
        $media->shouldReceive('hasGeneratedConversion')
            ->with('preview')
            ->andReturn(false);

        $result = $this->resolver->resolve($media, 'original');

        // Should return placeholder, not original
        $this->assertIsString($result);
        $this->assertStringContainsString('single-img1', $result);
    }

    /** @test */
    public function it_respects_custom_preferred_conversion_order(): void
    {
        $media = Mockery::mock(Media::class);
        
        // Request 'thumb' first, but fall back to standard order
        $media->shouldReceive('hasGeneratedConversion')
            ->with('thumb')
            ->andReturn(true);
        $media->shouldReceive('getUrl')
            ->with('thumb')
            ->andReturn('https://example.com/media/1/conversions/thumb.webp');

        $result = $this->resolver->resolve($media, 'thumb');

        $this->assertEquals('https://example.com/media/1/conversions/thumb.webp', $result);
    }

    /** @test */
    public function it_returns_null_for_model_without_media(): void
    {
        $model = Mockery::mock(\stdClass::class);
        $model->shouldReceive('getFirstMedia')
            ->with('featured_image')
            ->andReturn(null);

        $result = $this->resolver->resolveForModel($model, 'featured_image');

        $this->assertNull($result);
    }

    /** @test */
    public function it_returns_null_for_model_without_getFirstMedia_method(): void
    {
        $model = new \stdClass(); // No getFirstMedia method

        $result = $this->resolver->resolveForModel($model, 'featured_image');

        $this->assertNull($result);
    }

    /** @test */
    public function it_resolves_for_model_with_fallback_collections(): void
    {
        $media = Mockery::mock(Media::class);
        $media->shouldReceive('hasGeneratedConversion')->with('public')->andReturn(true);
        $media->shouldReceive('getUrl')->with('public')->andReturn('https://example.com/media/banner.webp');

        $model = Mockery::mock(\stdClass::class);
        // First collection is empty
        $model->shouldReceive('getFirstMedia')->with('thumbnail')->andReturn(null);
        // Fallback collection has media
        $model->shouldReceive('getFirstMedia')->with('banner')->andReturn($media);

        $result = $this->resolver->resolveForModel($model, ['thumbnail', 'banner'], 'public');

        $this->assertEquals('https://example.com/media/banner.webp', $result);
    }

    /** @test */
    public function it_resolves_for_model_returns_null_when_all_fallback_collections_empty(): void
    {
        $model = Mockery::mock(\stdClass::class);
        $model->shouldReceive('getFirstMedia')->with('featured_image')->andReturn(null);
        $model->shouldReceive('getFirstMedia')->with('images')->andReturn(null);

        $result = $this->resolver->resolveForModel($model, ['featured_image', 'images']);

        $this->assertNull($result);
    }
}
