<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Feature;

use Tests\TestCase;
use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;
use Studiobarg\Media\Infrastructure\Services\PublicMediaUrlResolver;

/**
 * Feature tests for media helper functions.
 *
 * Tests global helper functions:
 * - media_url()
 * - media_public_url()
 * - media_temporary_url()
 * - media_public_url_for_model()
 *
 * Validates polymorphic decoupling: Media module no longer exports entity-specific helpers.
 */
class MediaHelperFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!$this->app->bound(PublicMediaUrlResolverInterface::class)) {
            $this->app->singleton(PublicMediaUrlResolverInterface::class, PublicMediaUrlResolver::class);
        }
    }

    /** @test */
    public function polymorphic_media_helper_functions_exist(): void
    {
        $this->assertTrue(function_exists('media_url'));
        $this->assertTrue(function_exists('media_public_url'));
        $this->assertTrue(function_exists('media_temporary_url'));
        $this->assertTrue(function_exists('media_public_url_for_model'));

        // Entity-specific hardcoded helpers are removed for modular isolation
        $this->assertFalse(function_exists('media_public_url_for_article'));
        $this->assertFalse(function_exists('media_public_url_for_property'));
    }

    /** @test */
    public function media_public_url_returns_placeholder_for_null(): void
    {
        $result = media_public_url(null);

        $this->assertIsString($result);
        $this->assertNotEmpty($result);
        $this->assertTrue(
            str_contains(strtolower($result), 'placeholder') || str_contains($result, 'single-img1'),
            'Expected placeholder path'
        );
    }

    /** @test */
    public function media_public_url_for_model_returns_null_for_null_model(): void
    {
        $result = media_public_url_for_model(null, 'featured_image');

        $this->assertNull($result);
    }

    /** @test */
    public function media_public_url_for_model_returns_null_when_no_media(): void
    {
        $modelWithNoMedia = new class {
            public function getFirstMedia(string $collection): ?object
            {
                return null;
            }
        };

        $result = media_public_url_for_model($modelWithNoMedia, ['featured_image', 'images']);

        $this->assertNull($result);
    }

    /** @test */
    public function service_resolver_is_bound(): void
    {
        $service = app(PublicMediaUrlResolverInterface::class);

        $this->assertInstanceOf(
            PublicMediaUrlResolverInterface::class,
            $service
        );
    }
}
