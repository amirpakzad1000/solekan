<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final class ConfigSeoableResolver implements SeoableResolverInterface
{
    /** @var array<string, array<string, mixed>> */
    private array $runtimeDefinitions = [];

    /**
     * @param array<string, array<string, mixed>> $definition
     */
    public function register(string $alias, array $definition): void
    {
        $this->runtimeDefinitions[$alias] = $definition;
    }

    public function registered(): array
    {
        $configured = (array) config('seo.seoables', []);

        return array_replace_recursive($configured, $this->runtimeDefinitions);
    }

    public function resolveContext(object|string $seoable): SeoContextType
    {
        $className = is_object($seoable) ? get_class($seoable) : $seoable;
        $morphAlias = is_object($seoable) && method_exists($seoable, 'getMorphClass')
            ? $seoable->getMorphClass()
            : $className;

        foreach ($this->registered() as $alias => $definition) {
            $model = $definition['model'] ?? null;
            if (
                $alias === $morphAlias
                || $alias === $className
                || ($model !== null && ($model === $className || $model === $morphAlias))
            ) {
                $context = $definition['context'] ?? $alias;
                if ($context instanceof SeoContextType) {
                    return $context;
                }

                return SeoContextType::tryFrom((string) $context) ?? SeoContextType::fromString('page');
            }
        }

        $basename = strtolower(class_basename($className));
        $normalized = str_replace(['eloquent', 'model'], '', $basename);
        $normalized = trim((string) preg_replace('/[^a-z0-9_-]+/', '-', $normalized), '-_');

        return SeoContextType::tryFrom($normalized) ?? SeoContextType::fromString('page');
    }

    public function resolveModelClass(string $aliasOrClass): ?string
    {
        $definitions = $this->registered();
        if (isset($definitions[$aliasOrClass]['model'])) {
            $model = (string) $definitions[$aliasOrClass]['model'];

            return class_exists($model) ? $model : null;
        }

        return class_exists($aliasOrClass) ? $aliasOrClass : null;
    }

    public function pathMap(): array
    {
        $map = (array) config('seo.redirects.path_map', []);

        foreach ($this->registered() as $alias => $definition) {
            $context = (string) ($definition['context'] ?? $alias);
            $segments = (array) ($definition['path_segments'] ?? [$alias]);
            foreach ($segments as $segment) {
                if (is_string($segment) && $segment !== '') {
                    $map[$segment] = $context;
                }
            }
        }

        return $map;
    }

    public function paramKeys(): array
    {
        $keys = [];
        foreach ($this->registered() as $alias => $definition) {
            foreach ((array) ($definition['param_keys'] ?? [$alias]) as $key) {
                if (is_string($key) && $key !== '') {
                    $keys[] = $key;
                }
            }
        }

        return array_values(array_unique($keys));
    }
}
