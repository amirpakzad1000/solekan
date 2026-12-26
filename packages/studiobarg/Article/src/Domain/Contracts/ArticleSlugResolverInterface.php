<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

interface ArticleSlugResolverInterface
{
    public function resolveSlug(string $articleId, string $locale): ?string;

    /**
     * @return array<string, string> Map of [locale => slug]
     */
    public function resolveAllSlugs(string $articleId): array;

    /**
     * @param array<string> $articleIds
     * @param string $locale
     * @return array<string, string> Map of [articleId => slug]
     */
    public function batchResolveSlugsForLocale(array $articleIds, string $locale): array;

    public function findArticleIdBySlug(string $slug, ?string $locale = null): ?string;

    /**
     * @param array<string, mixed> $translations
     */
    public function syncSlugs(string $articleId, array $translations, string $morphClass = 'article'): void;
}
