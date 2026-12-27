<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Adapters;

use Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface;

/**
 * In-memory keyed registry for selectable option sources registered by host modules.
 */
final class InMemorySelectableOptionsRegistry implements SettingsSelectableOptionsPortInterface
{
    /** @var array<string, callable(): list<array{id: string, label: string, featured?: bool}>> */
    private array $resolvers = [];

    public function registerSource(string $source, callable $resolver): void
    {
        $this->resolvers[$source] = $resolver;
    }

    public function getOptionsFor(string $source): array
    {
        if (! isset($this->resolvers[$source])) {
            return [];
        }

        try {
            $result = ($this->resolvers[$source])();

            return is_array($result) ? array_values($result) : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
