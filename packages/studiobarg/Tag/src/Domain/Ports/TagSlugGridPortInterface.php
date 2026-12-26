<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Ports;

/** Optional bulk slug read; never perform a request-wide N+1 lookup. */
interface TagSlugGridPortInterface
{
    /** @param list<string> $tagIds @return array<string, string> */
    public function getForLocale(array $tagIds, string $locale): array;
}
