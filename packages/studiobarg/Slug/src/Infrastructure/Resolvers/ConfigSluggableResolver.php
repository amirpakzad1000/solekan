<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Resolvers;

use Studiobarg\Slug\Domain\Ports\SluggableResolverInterface;

final class ConfigSluggableResolver implements SluggableResolverInterface
{
    /**
     * @var array<string, array{pattern:string, model?:string}>
     */
    private array $registry = [];

    public function __construct()
    {
        $this->loadFromConfig();
    }

    public function register(string $alias, string $pattern, ?string $modelClass = null): void
    {
        if ($alias === '' || $pattern === '') {
            return;
        }

        $entry = ['pattern' => $pattern];
        if ($modelClass !== null && $modelClass !== '') {
            $entry['model'] = $modelClass;
        }

        $this->registry[$alias] = $entry;
    }

    public function isAllowed(string $alias): bool
    {
        return isset($this->registry[$alias]);
    }

    public function resolvePattern(string $alias): string
    {
        if (isset($this->registry[$alias]['pattern'])) {
            return $this->registry[$alias]['pattern'];
        }

        try {
            if (function_exists('config')) {
                $pattern = config("slug.patterns.{$alias}");
                if (is_string($pattern) && $pattern !== '') {
                    return $pattern;
                }

                $default = config('slug.patterns.default');
                if (is_string($default) && $default !== '') {
                    return $default;
                }
            }
        } catch (\Throwable) {
        }

        return '{locale}/{slug}';
    }

    private function loadFromConfig(): void
    {
        try {
            if (!function_exists('config')) {
                return;
            }

            $patterns = (array) config('slug.patterns', []);
            foreach ($patterns as $alias => $pattern) {
                if (is_string($alias) && is_string($pattern) && $pattern !== '') {
                    $this->registry[$alias] = ['pattern' => $pattern];
                }
            }

            $sluggables = (array) config('slug.sluggables', []);
            foreach ($sluggables as $alias => $definition) {
                if (!is_string($alias) || $alias === '') {
                    continue;
                }

                if (is_string($definition) && $definition !== '') {
                    $this->registry[$alias] = ['pattern' => $definition];
                } elseif (is_array($definition) && !empty($definition['pattern']) && is_string($definition['pattern'])) {
                    $this->registry[$alias] = [
                        'pattern' => $definition['pattern'],
                        ...(isset($definition['model']) && is_string($definition['model']) ? ['model' => $definition['model']] : []),
                    ];
                }
            }
        } catch (\Throwable) {
        }
    }
}
