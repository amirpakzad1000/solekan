<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Domain\Ports\ContextualLinkSourceInterface;

/** A missing source is not an empty, successfully scanned site. */
final class UnavailableContextualLinkSource implements ContextualLinkSourceInterface
{
    public function inventory(int $limit): array
    {
        throw new \RuntimeException('Register a contextual link source for this application before scanning stored content.');
    }

    public function inspectArticlePaths(array $paths): array
    {
        return [];
    }
}
