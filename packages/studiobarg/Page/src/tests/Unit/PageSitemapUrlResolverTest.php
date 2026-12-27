<?php

declare(strict_types=1);

namespace Studiobarg\Page\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Page\Infrastructure\Adapters\PageSitemapUrlResolver;

final class PageSitemapUrlResolverTest extends TestCase
{
    public function test_it_resolves_canonical_frontend_url(): void
    {
        $resolver = new PageSitemapUrlResolver();

        $this->assertSame('/fa/about-us', $resolver->resolveUrl('about-us', 'fa'));
        $this->assertSame('/en/about-us', $resolver->resolveUrl('about-us', 'en'));

        // Normalizes when prefix already present
        $this->assertSame('/fa/about-us', $resolver->resolveUrl('fa/about-us', 'fa'));
        $this->assertSame('/en/about-us', $resolver->resolveUrl('en/about-us', 'en'));
    }
}
