<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Studiobarg\Seo\Domain\Contracts\SeoPathResolverInterface;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;

final class ConfigSeoPathResolver implements SeoPathResolverInterface
{
    public function __construct(private readonly SeoableResolverInterface $entities) {}

    public function path(string $context, string $slug, ?string $locale = null): string
    {
        $prefixes = (array) config('seo.path_prefixes', []);
        $prefix = $prefixes[$context] ?? null;
        if ($prefix === null) {
            foreach ($this->entities->registered() as $alias => $definition) {
                if (($definition['context'] ?? $alias) === $context) {
                    $prefix = $definition['path_prefix'] ?? '';
                    break;
                }
            }
        }
        $parts = [];
        if ($locale !== null && config('seo.locale_prefix', false)) {
            $parts[] = $locale;
        }
        foreach (explode('/', trim((string) $prefix . '/' . $slug, '/')) as $part) {
            if ($part !== '') {
                $parts[] = $part;
            }
        }
        return '/' . implode('/', array_map(static fn ($part) => rawurlencode(rawurldecode($part)), $parts));
    }
}
