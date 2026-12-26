<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Application\IntegrationEvents\ArticleUpdatedIntegrationEvent;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandleArticleUpdatedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(ArticleUpdatedIntegrationEvent $event): void
    {
        try {
            $this->seoSyncService->syncUpdated(
                seoableId: $event->articleId,
                seoableType: ArticleModel::class,
                context: 'article',
                translations: $event->translations,
                schemaType: 'article',
                sitemapPriority: 0.8,
                sitemapChangefreq: 'monthly',
            );
        } catch (\Throwable $e) {
            Log::error('[HandleArticleUpdatedSeo] Failed', [
                'articleId' => $event->articleId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
