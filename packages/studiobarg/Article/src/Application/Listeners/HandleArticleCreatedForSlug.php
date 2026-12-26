<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Application\IntegrationEvents\ArticleCreatedIntegrationEvent;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;

final readonly class HandleArticleCreatedForSlug
{
    public function __construct(
        private EntitySlugSyncService $syncService,
    ) {}

    public function handle(ArticleCreatedIntegrationEvent $event): void
    {
        $locale = (string) config('app.locale', 'fa');

        if (!isset($event->translations[$locale]) || empty($event->translations[$locale]['title'])) {
            Log::warning('[HandleArticleCreatedForSlug] Missing title for default locale', [
                'articleId' => $event->articleId,
                'locale' => $locale,
            ]);

            return;
        }

        $this->syncService->syncCreated(
            modelType: 'article',
            modelId: (string) $event->articleId,
            translations: [$locale => $event->translations[$locale]],
            patternType: 'article',
            patternVariables: [
                'year' => $event->occurredAt->format('Y'),
                'month' => $event->occurredAt->format('m'),
            ],
        );
    }
}
