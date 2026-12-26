<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Contracts;

/**
 * Single source of truth for slug generation.
 * Framework-agnostic: no Illuminate, no config() in implementations used by Domain.
 */
interface SlugGeneratorInterface
{
    /**
     * Produce a URL-safe slug from raw text.
     * Empty or non-slugifiable input should yield a safe fallback (e.g. short hash).
     */
    public function slugify(string $text): string;

    /**
     * Ensure slug is unique by appending numeric suffix (-2, -3, …) when existsFn returns true.
     *
     * @param callable(string): bool $existsFn Receives candidate slug, returns true if it already exists
     */
    public function makeUnique(string $baseSlug, callable $existsFn): string;
}
