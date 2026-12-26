<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Actions;

use Studiobarg\Article\Application\Services\ArticleSlugService;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

/**
 * Domain Action responsible for synchronizing localized article translation slugs
 * directly into the central `slugs` table.
 */
class SyncArticleSlugsAction
{
    public function __construct(
        private readonly ArticleSlugService $slugService,
    ) {}

    /**
     * Execute slug synchronization for an article across all provided locale translations.
     *
     * @param string $articleId Article UUID
     * @param array<string, array{title?: string|null, slug?: string|null}> $translations Array of locale => fields
     */
    public function execute(string $articleId, array $translations): void
    {
        $morphClass = (new ArticleModel())->getMorphClass();
        $this->slugService->syncSlugs($articleId, $translations, $morphClass);
    }
}
