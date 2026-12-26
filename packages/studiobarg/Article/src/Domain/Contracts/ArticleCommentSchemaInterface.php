<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Contracts;

interface ArticleCommentSchemaInterface
{
    public function getArticleJsonLd(string $articleId, string $locale, string $title, string $url): ?string;
}
