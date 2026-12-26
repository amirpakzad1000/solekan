<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Application\IntegrationEvents\ArticleUpdatedIntegrationEvent;
use Studiobarg\Article\Infrastructure\Repositories\ArticleTranslationRepository;

final readonly class SyncArticleTranslationOnUpdated
{
    public function __construct(
        private ArticleTranslationRepository $translations,
    ) {}

    public function handle(ArticleUpdatedIntegrationEvent $event): void
    {
        Log::info('[SyncArticleTranslationOnUpdated] triggered', [
            'articleId' => $event->articleId,
            'locales'   => array_keys($event->translations),
        ]);

        foreach ($event->translations as $locale => $fields) {
            if (! is_string($locale) || ! is_array($fields)) {
                continue;
            }

            $this->translations->upsert($event->articleId, $locale, $fields);
        }
    }
}
