<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;
use Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry;

final class SitemapContextRegistryTest extends TestCase
{
    public function test_it_registers_and_retrieves_contexts(): void
    {
        $registry = new SitemapContextRegistry();

        $resolver = new class implements SitemapUrlResolverInterface {
            public function resolveUrl(string $slug, string $locale): string
            {
                return "/custom/{$slug}";
            }

            public function batchResolveSlugs(array $modelIds, string $locale): array
            {
                return [];
            }
        };

        $registry->register('custom', $resolver, 0.9, 'daily');

        $this->assertTrue($registry->has('custom'));
        $this->assertFalse($registry->has('non_existent'));
        $this->assertSame($resolver, $registry->getResolver('custom'));
        $this->assertSame(0.9, $registry->getPriority('custom'));
        $this->assertSame('daily', $registry->getChangefreq('custom'));
        $this->assertContains('custom', $registry->registeredContexts());
    }
}
