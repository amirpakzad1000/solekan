<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Ports;

/**
 * Keyed registry/port allowing external modules to register selectable option
 * sources (e.g. services, categories, products) without coupling Settings.
 */
interface SettingsSelectableOptionsPortInterface
{
    /**
     * Register a resolver callable returning list<array{id: string, label: string, featured?: bool}>.
     */
    public function registerSource(string $source, callable $resolver): void;

    /**
     * @return list<array{id: string, label: string, featured?: bool}>
     */
    public function getOptionsFor(string $source): array;
}
