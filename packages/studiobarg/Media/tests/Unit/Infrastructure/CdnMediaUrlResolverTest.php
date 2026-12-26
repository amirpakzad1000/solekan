<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Infrastructure;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Infrastructure\Services\CdnMediaUrlResolver;

class CdnMediaUrlResolverTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private MediaUrlResolverInterface $inner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inner = Mockery::mock(MediaUrlResolverInterface::class);
    }

    #[Test]
    public function it_rewrites_local_domain_to_cdn_when_configured(): void
    {
        $this->inner->shouldReceive('resolve')
            ->with('media-123', 'thumb')
            ->once()
            ->andReturn('http://studiobarg.test/storage/modules/property/10/photo.jpg');

        $cdnResolver = new CdnMediaUrlResolver($this->inner, 'https://cdn.studiobarg.ir');
        $resolved = $cdnResolver->resolve('media-123', 'thumb');

        $this->assertEquals(
            'https://cdn.studiobarg.ir/storage/modules/property/10/photo.jpg',
            $resolved
        );
    }

    #[Test]
    public function it_rewrites_public_conversion_urls_to_cdn(): void
    {
        $this->inner->shouldReceive('resolvePublic')
            ->with('media-123', 'public')
            ->once()
            ->andReturn('https://studiobarg.com/storage/modules/article/5/banner-public.webp');

        $cdnResolver = new CdnMediaUrlResolver($this->inner, 'https://media-cdn.arvancloud.ir');
        $resolved = $cdnResolver->resolvePublic('media-123', 'public');

        $this->assertEquals(
            'https://media-cdn.arvancloud.ir/storage/modules/article/5/banner-public.webp',
            $resolved
        );
    }

    #[Test]
    public function it_preserves_signed_temporary_urls_without_rewriting_the_host(): void
    {
        $this->inner->shouldReceive('resolveTemporary')
            ->with('media-private', 3600)
            ->once()
            ->andReturn('http://localhost/storage/private/doc.pdf?expires=1700000000&signature=abcdef12345');

        $cdnResolver = new CdnMediaUrlResolver($this->inner, 'https://cdn.studiobarg.ir');
        $resolved = $cdnResolver->resolveTemporary('media-private', 3600);

        $this->assertEquals(
            'http://localhost/storage/private/doc.pdf?expires=1700000000&signature=abcdef12345',
            $resolved
        );
    }

    #[Test]
    public function it_leaves_url_unchanged_when_cdn_url_is_null_or_empty(): void
    {
        $originalUrl = 'http://localhost/storage/modules/property/1/image.jpg';

        $this->inner->shouldReceive('resolve')
            ->with('media-123', '')
            ->once()
            ->andReturn($originalUrl);

        $cdnResolver = new CdnMediaUrlResolver($this->inner, null);
        $resolved = $cdnResolver->resolve('media-123', '');

        $this->assertEquals($originalUrl, $resolved);
    }

    #[Test]
    public function it_does_not_double_prefix_urls_already_on_cdn(): void
    {
        $cdnUrl = 'https://cdn.studiobarg.ir';
        $alreadyOnCdn = 'https://cdn.studiobarg.ir/storage/modules/property/1/image.jpg';

        $this->inner->shouldReceive('resolve')
            ->with('media-123', '')
            ->once()
            ->andReturn($alreadyOnCdn);

        $cdnResolver = new CdnMediaUrlResolver($this->inner, $cdnUrl);
        $resolved = $cdnResolver->resolve('media-123', '');

        $this->assertEquals($alreadyOnCdn, $resolved);
    }
}

