<?php

declare(strict_types=1);

namespace Studiobarg\Category\Domain\Ports;

interface CategorySeoPortInterface
{
    /**
     * Return SEO metadata keyed by locale: ['fa' => ['meta_title' => ..., 'meta_description' => ...]].
     *
     * @return array<string, array{meta_title: ?string, meta_description: ?string}>
     */
    public function getSeoData(string $categoryId): array;

    public function isAvailable(): bool;

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncCreated(string $categoryId, array $translations): void;

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncUpdated(string $categoryId, array $translations): void;

    public function deleteForCategory(string $categoryId): void;
}
