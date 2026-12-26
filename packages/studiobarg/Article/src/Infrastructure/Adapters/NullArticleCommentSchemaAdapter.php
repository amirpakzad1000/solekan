<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Studiobarg\Article\Domain\Contracts\ArticleCommentSchemaInterface;

final class NullArticleCommentSchemaAdapter implements ArticleCommentSchemaInterface
{
    public function getArticleJsonLd(string $articleId, string $locale, string $title, string $url): ?string
    {
        if (class_exists(\Studiobarg\Comments\Domain\Services\CommentSeoService::class)
            && class_exists(\Studiobarg\Comments\Domain\ValueObjects\CommentTarget::class)) {
            try {
                $target = new \Studiobarg\Comments\Domain\ValueObjects\CommentTarget(
                    'article',
                    $articleId,
                    $locale
                );

                $commentService = app(\Studiobarg\Comments\Domain\Services\CommentSeoService::class);
                return $commentService->articleJsonLd($target, $title, $url);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
