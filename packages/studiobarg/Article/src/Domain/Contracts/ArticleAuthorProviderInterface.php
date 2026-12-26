<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

interface ArticleAuthorProviderInterface
{
    public function findAuthor(string|int $authorId): ?object;

    /**
     * @return array<string|int, string>
     */
    public function getAuthorsForSelect(): array;
}
