<?php

declare(strict_types=1);

namespace Studiobarg\Article\Domain\Services;

use Illuminate\Support\Str;
use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Domain\Interfaces\ArticleFaqProvider;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Article\Domain\Interfaces\SpecialOfferProvider;
use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;

class ArticleDomainService
{
    public function __construct(
        private readonly ArticleRepositoryInterface $repository,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    /**
     * Validate publishing logic: ensure valid status transition and translatable content.
     */
    public function canPublish(Article $article): bool
    {
        if (!$article->getStatus()->canTransitionTo(ArticleStatus::published())) {
            return false;
        }

        $translations = $article->getTranslations();
        if (empty($translations)) {
            return false;
        }

        foreach ($translations as $translation) {
            $hasTitle = !empty(trim($translation->title));
            $hasBody = !empty(trim($translation->bodyHtml ?? '')) || !empty($translation->bodyDelta);

            if ($hasTitle && $hasBody) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate reading time from body content (supports Unicode/Persian text).
     */
    public function calculateReadingTime(string $body): int
    {
        $cleanText = strip_tags($body);
        $words = preg_split('/\s+/u', trim($cleanText), -1, PREG_SPLIT_NO_EMPTY);
        $wordCount = is_array($words) ? count($words) : 0;

        return (int) max(1, (int) ceil($wordCount / 200));
    }

    /**
     * Generate unique slug from title.
     */
    public function generateUniqueSlug(string $title, ?string $excludeId = null, ?string $locale = null): string
    {
        $baseSlug = Str::slug($title);
        if ($baseSlug === '') {
            $baseSlug = 'article-' . bin2hex(random_bytes(4));
        }

        $slug = $baseSlug;
        $counter = 1;

        while ($this->slugExists($slug, $excludeId, $locale)) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }

    /**
     * Validate entity creation rules.
     */
    public function validateArticleCreation(
        string $title,
        string $body,
        ?string $categoryId = null
    ): array {
        $errors = [];

        if (empty(trim($title))) {
            $errors['title'] = 'Title is required';
        }

        if (empty(trim($body))) {
            $errors['body'] = 'Body is required';
        }

        if (mb_strlen($title) > 255) {
            $errors['title'] = 'Title must not exceed 255 characters';
        }

        return $errors;
    }

    /**
     * Check if slug exists.
     */
    private function slugExists(string $slug, ?string $excludeId = null, ?string $locale = null): bool
    {
        $article = $this->repository->findBySlug($slug, $locale);

        if ($article === null) {
            return false;
        }

        if ($excludeId !== null && $article->getId() === $excludeId) {
            return false;
        }

        return true;
    }

    /**
     * Ensure external modules respond properly.
     */
    public function validateExternalDependencies(
        string $articleId,
        ArticleFaqProvider $faqProvider,
        SpecialOfferProvider $offerProvider
    ): bool {
        try {
            $faqProvider->getFaqs($articleId);
            $offerProvider->getOffersForArticle($articleId);
            return true;
        } catch (\Throwable $e) {
            if ($this->logger !== null) {
                $this->logger->warning('External dependency validation failed', [
                    'article_id' => $articleId,
                    'error' => $e->getMessage(),
                ]);
            }
            return false;
        }
    }
}
