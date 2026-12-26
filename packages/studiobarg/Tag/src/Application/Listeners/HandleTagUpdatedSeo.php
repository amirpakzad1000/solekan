<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;
use Studiobarg\Tag\Application\IntegrationEvents\TagUpdatedIntegration;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final readonly class HandleTagUpdatedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(TagUpdatedIntegration $event): void
    {
        try {
            $this->seoSyncService->syncUpdated(
                seoableId: $event->tagId,
                seoableType: TagModel::class,
                context: 'tag',
                translations: $event->translations,
                schemaType: 'CollectionPage',
                sitemapPriority: 0.5,
                sitemapChangefreq: 'monthly',
            );
        } catch (\Throwable $e) {
            Log::error('[HandleTagUpdatedSeo] Failed', [
                'tagId' => $event->tagId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
