<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Article\Application\IntegrationEvents\ArticleCreatedIntegrationEvent;
use Studiobarg\Article\Application\IntegrationEvents\ArticleDeletedIntegrationEvent;
use Studiobarg\Article\Application\IntegrationEvents\ArticleMediaUpdatedIntegrationEvent;
use Studiobarg\Article\Application\IntegrationEvents\ArticleUpdatedIntegrationEvent;
use Studiobarg\Article\Application\Listeners\HandleArticleCreatedForSlug;
use Studiobarg\Article\Application\Listeners\HandleArticleCreatedSeo;
use Studiobarg\Article\Application\Listeners\HandleArticleDeletedSeo;
use Studiobarg\Article\Application\Listeners\HandleArticleMediaUpdated;
use Studiobarg\Article\Application\Listeners\HandleArticleUpdatedSeo;
use Studiobarg\Article\Application\Listeners\SyncArticleTranslationOnCreated;
use Studiobarg\Article\Application\Listeners\SyncArticleTranslationOnUpdated;
use Studiobarg\Article\Infrastructure\Repositories\ArticleTranslationRepository;

final class EventArticleIntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ArticleTranslationRepository::class);
    }

    public function boot(SyncEventBus $bus, EventRegistrarInterface $registrar): void
    {
        // Register event classes into the package's EventTypeRegistry.
        $registrar->register('article.created', 1, ArticleCreatedIntegrationEvent::class);
        $registrar->register('article.updated', 1, ArticleUpdatedIntegrationEvent::class);
        $registrar->register('article.deleted', 1, ArticleDeletedIntegrationEvent::class);
        $registrar->register('article.media.updated', 1, ArticleMediaUpdatedIntegrationEvent::class);

        // Subscribe in-process listeners.
        $bus->subscribe(ArticleCreatedIntegrationEvent::class, SyncArticleTranslationOnCreated::class);
        $bus->subscribe(ArticleCreatedIntegrationEvent::class, HandleArticleCreatedForSlug::class);
        $bus->subscribe(ArticleUpdatedIntegrationEvent::class, SyncArticleTranslationOnUpdated::class);

        if (class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class)) {
            $bus->subscribe(ArticleCreatedIntegrationEvent::class, HandleArticleCreatedSeo::class);
            $bus->subscribe(ArticleUpdatedIntegrationEvent::class, HandleArticleUpdatedSeo::class);
            $bus->subscribe(ArticleDeletedIntegrationEvent::class, HandleArticleDeletedSeo::class);
        }

        if (class_exists(\Studiobarg\Media\Infrastructure\Providers\MediaServiceProvider::class)) {
            $bus->subscribe(ArticleMediaUpdatedIntegrationEvent::class, HandleArticleMediaUpdated::class);
        }
    }
}
