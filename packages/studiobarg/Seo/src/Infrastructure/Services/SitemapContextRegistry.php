<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface;

final class SitemapContextRegistry
{
    /**
     * Registered sitemap contexts and their options.
     *
     * @var array<string, array{resolver: ?SitemapUrlResolverInterface, priority: float, changefreq: string}>
     */
    private array $contexts = [];

    /**
     * Register a context with an optional resolver and default sitemap options.
     */
    public function register(
        string $context,
        ?SitemapUrlResolverInterface $resolver = null,
        float $priority = 0.5,
        string $changefreq = 'weekly'
    ): void {
        $this->contexts[$context] = [
            'resolver' => $resolver,
            'priority' => $priority,
            'changefreq' => $changefreq,
        ];
    }

    public function has(string $context): bool
    {
        return isset($this->contexts[$context]);
    }

    public function getResolver(string $context): ?SitemapUrlResolverInterface
    {
        return $this->contexts[$context]['resolver'] ?? null;
    }

    public function getPriority(string $context): float
    {
        return $this->contexts[$context]['priority'] ?? 0.5;
    }

    public function getChangefreq(string $context): string
    {
        return $this->contexts[$context]['changefreq'] ?? 'weekly';
    }

    /**
     * @return array<string, array{resolver: ?SitemapUrlResolverInterface, priority: float, changefreq: string}>
     */
    public function all(): array
    {
        return $this->contexts;
    }

    /**
     * @return array<int, string>
     */
    public function registeredContexts(): array
    {
        return array_keys($this->contexts);
    }
}
