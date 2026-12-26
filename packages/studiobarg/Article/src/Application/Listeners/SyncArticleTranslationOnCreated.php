<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Listeners;

use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Application\IntegrationEvents\ArticleCreatedIntegrationEvent;
use Studiobarg\Article\Domain\Services\ArticleDomainService;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Repositories\ArticleTranslationRepository;

final readonly class SyncArticleTranslationOnCreated
{
    public function __construct(
        private ArticleTranslationRepository $translations,
    ) {}

    public function handle(ArticleCreatedIntegrationEvent $event): void
    {
        $this->persistTranslations($event->articleId, $event->translations, 'created');
    }

    private function persistTranslations(string $articleId, array $translations, string $action): void
    {
        Log::info("[SyncArticleTranslationOn{$action}] triggered", [
            'articleId' => $articleId,
            'locales'   => array_keys($translations),
        ]);

        foreach ($translations as $locale => $fields) {
            if (! is_string($locale) || ! is_array($fields)) {
                continue;
            }

            $this->translations->upsert($articleId, $locale, $fields);

            if ($locale === app()->getLocale() && ! empty($fields['body_html'])) {
                $readingTime = app(ArticleDomainService::class)
                    ->calculateReadingTime((string) $fields['body_html']);

                ArticleModel::query()
                    ->whereKey($articleId)
                    ->update(['reading_time' => $readingTime]);
            }
        }
    }
}
