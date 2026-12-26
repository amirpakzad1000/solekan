<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Ports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TagContentPortInterface
{
    /**
     * Resolve tagged content items (e.g. articles) for a given tag slug and locale.
     *
     * @param string $slug Tag slug
     * @param string $locale Current locale
     * @param int $perPage Items per page
     * @return LengthAwarePaginator
     */
    public function getItemsByTagSlug(string $slug, string $locale, int $perPage = 12): LengthAwarePaginator;
}
