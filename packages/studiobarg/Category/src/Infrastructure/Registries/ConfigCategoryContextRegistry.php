<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Registries;

use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class ConfigCategoryContextRegistry implements CategoryContextRegistryInterface
{
    /** @var array<string, string> */
    private array $contexts = [];

    /**
     * @param array<string, string> $initialContexts
     */
    public function __construct(array $initialContexts = [])
    {
        foreach ($initialContexts as $key => $label) {
            if (is_string($key) && trim($key) !== '') {
                $this->register($key, is_string($label) && $label !== '' ? $label : $key);
            }
        }
    }

    public function register(string $key, string $label): void
    {
        $normalized = Context::fromString($key)->getValue();

        $this->contexts[$normalized] = $label;
    }

    public function all(): array
    {
        return $this->contexts;
    }

    public function has(string $key): bool
    {
        return array_key_exists(Context::normalize($key), $this->contexts);
    }

    public function getLabel(string $key): string
    {
        $normalized = Context::normalize($key);

        return $this->contexts[$normalized] ?? ucfirst($normalized);
    }

    public function keys(): array
    {
        return array_keys($this->contexts);
    }

    public function defaultKey(): string
    {
        $configured = Context::normalize((string) config('category.default_context', Context::BLOG));
        if ($configured !== '' && $this->has($configured)) {
            return $configured;
        }

        $keys = $this->keys();

        return $keys[0] ?? Context::BLOG;
    }
}
