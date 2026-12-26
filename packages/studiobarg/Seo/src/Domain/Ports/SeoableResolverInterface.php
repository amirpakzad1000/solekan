<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Ports;

use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

interface SeoableResolverInterface
{
    /**
     * Resolve SeoContextType for an entity object or morph/class name.
     */
    public function resolveContext(object|string $seoable): SeoContextType;

    /**
     * Resolve Eloquent model class for a configured alias or class string.
     */
    public function resolveModelClass(string $aliasOrClass): ?string;

    /**
     * Return all configured seoable entries keyed by alias.
     *
     * @return array<string, array<string, mixed>>
     */
    public function registered(): array;

    /**
     * Runtime OCP registration hook for host apps or modules.
     *
     * @param array<string, mixed> $definition
     */
    public function register(string $alias, array $definition): void;

    /**
     * URL first-segment to context map (e.g., ['articles' => 'article']).
     *
     * @return array<string, string>
     */
    public function pathMap(): array;

    /**
     * Candidate view data / route parameter keys representing entities.
     *
     * @return array<int, string>
     */
    public function paramKeys(): array;
}
