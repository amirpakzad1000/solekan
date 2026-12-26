<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Studiobarg\Tag\Domain\Ports\TagContentPortInterface;

final class NullTagContentAdapter implements TagContentPortInterface
{
    public function getItemsByTagSlug(string $slug, string $locale, int $perPage = 12): LengthAwarePaginator
    {
        return new Paginator([], 0, max(1, $perPage), 1, ['path' => Paginator::resolveCurrentPath()]);
    }
}
