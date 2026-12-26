<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Application\IntegrationEvents\ArticleDeletedIntegrationEvent;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class HandleArticleDeletedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(ArticleDeletedIntegrationEvent $event): void
    {
        try {
            $this->seoSyncService->syncDeleted(
                seoableId: $event->articleId,
                seoableType: ArticleModel::class,
                forceDelete: true,
            );
        } catch (\Throwable $e) {
            Log::error('[HandleArticleDeletedSeo] Failed', [
                'articleId' => $event->articleId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
