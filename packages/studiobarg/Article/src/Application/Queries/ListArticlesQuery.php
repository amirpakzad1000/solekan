<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Queries;

final class ListArticlesQuery
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?array $categoryIds = null,
        public readonly ?array $authorIds = null,
        public readonly string|int|null $status = null,
        public readonly int $perPage = 20,
        public readonly bool $publishedOnly = false,
        public readonly bool $trashed = false,
        public readonly ?string $publishedFrom = null,
        public readonly ?string $publishedUntil = null
    ) {
    }

    public static function all(int $perPage = 20): self
    {
        return new self(perPage: $perPage);
    }

    public static function published(int $perPage = 20): self
    {
        return new self(perPage: $perPage, publishedOnly: true);
    }

    public static function search(?string $query, int $perPage = 20): self
    {
        return new self(search: $query, perPage: $perPage);
    }

    public static function publishedSearch(string $query, int $perPage = 20): self
    {
        return new self(search: $query, perPage: $perPage, publishedOnly: true);
    }

    public static function publishedArchive(string $from, string $until, int $perPage = 20): self
    {
        return new self(
            perPage: $perPage,
            publishedOnly: true,
            publishedFrom: $from,
            publishedUntil: $until,
        );
    }

    public static function withFilters(
        ?string $search = null,
        ?array $categoryIds = null,
        ?array $authorIds = null,
        string|int|null $status = null,
        int $perPage = 20
    ): self {
        return new self(
            search: $search,
            categoryIds: $categoryIds,
            authorIds: $authorIds,
            status: $status,
            perPage: $perPage
        );
    }

    public static function trashed(int $perPage = 20): self
    {
        return new self(perPage: $perPage, trashed: true);
    }
}
