<?php

namespace Studiobarg\Article\Domain\Interfaces;

use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Domain\Collections\ArticleCollection;
use Studiobarg\Article\Domain\Collections\PaginatedResult;

interface ArticleRepositoryInterface
{
    public function findById(string $id): ?Article;

    public function findByIdWithTrashed(string $id): ?Article;

    public function findBySlug(string $slug, string $locale): ?Article;

    public function save(Article $article): Article;

    public function delete(string $id): bool;

    public function paginate(int $perPage = 20): PaginatedResult;

    public function findPublished(string $locale, int $perPage = 20): PaginatedResult;

    public function findByCategory(string $categoryId, string $locale, int $perPage = 20): PaginatedResult;

    public function search(string $query, string $locale, int $perPage = 20): PaginatedResult;

    public function findRelated(Article $article, string $locale, int $limit = 5): ArticleCollection;

    public function findPopular(string $locale, int $limit = 10): ArticleCollection;

    public function findLatest(string $locale, int $limit = 5): ArticleCollection;

    public function searchWithFilters(?string $query, ?array $categoryIds, ?array $authorIds, ?string $status, string $locale, int $perPage = 20): PaginatedResult;

    public function getTrashed(int $perPage = 20): PaginatedResult;

    public function restore(string $id): bool;

    public function forceDelete(string $id): bool;

    public function updateStatus(string $id, string $status): bool;

    public function incrementViews(string $id): void;

    public function getArticlesByAuthor(string $authorId, string $locale, int $perPage = 20): PaginatedResult;

    public function findArticlesByTagSlug(string $tagSlug, string $locale, int $perPage = 20): PaginatedResult;

    public function findPublishedByYearMonth(int $year, ?int $month, string $locale, int $perPage = 20): PaginatedResult;

    public function getStats(): array;

    public function slugExists(string $slug, string $locale, ?string $ignoreId = null): bool;
}
