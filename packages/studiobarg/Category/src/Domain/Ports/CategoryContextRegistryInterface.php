<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Ports;

interface CategoryContextRegistryInterface
{
    /**
     * Register (or override) a category context/type key and its human-readable label.
     */
    public function register(string $key, string $label): void;

    /**
     * Return all registered contexts keyed by normalized lowercase key => label.
     *
     * @return array<string, string>
     */
    public function all(): array;

    /**
     * Check whether a context key (normalized) is registered.
     */
    public function has(string $key): bool;

    /**
     * Get the label for a registered context key, or a fallback string.
     */
    public function getLabel(string $key): string;

    /**
     * Return normalized registered context keys.
     *
     * @return list<string>
     */
    public function keys(): array;

    /**
     * Return the default context key when none is specified in requests.
     */
    public function defaultKey(): string;
}
