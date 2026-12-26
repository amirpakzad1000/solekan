<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;
use Studiobarg\Tag\Application\IntegrationEvents\TagDeletedIntegration;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final readonly class HandleTagDeletedSeo
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function handle(TagDeletedIntegration $event): void
    {
        try {
            $this->seoSyncService->syncDeleted(
                seoableId: $event->tagId,
                seoableType: TagModel::class,
                forceDelete: true,
            );
        } catch (\Throwable $e) {
            Log::error('[HandleTagDeletedSeo] Failed', [
                'tagId' => $event->tagId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
