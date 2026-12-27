<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

interface TeamMediaPortInterface
{
    /**
     * Resolve WebP card thumbnail URL for archive/homepage cards.
     */
    public function resolveCardImageUrl(?object $model, int $fallbackIndex = 0): string;

    /**
     * Resolve WebP portrait URL for team-details page.
     */
    public function resolvePortraitImageUrl(?object $model): string;

    public function attachUploads(?object $model, ?object $cardImage = null, ?object $portraitImage = null): void;

    public function clearMedia(?object $model): void;
}
