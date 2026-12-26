<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Article\Application\IntegrationEvents\ArticleUpdatedIntegrationEvent;
use Studiobarg\Article\Application\Services\ArticleSlugService;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface;
use Studiobarg\Article\Domain\Entities\ArticleTranslation;
use Studiobarg\Article\Domain\Events\ArticlePublished;
use Studiobarg\Article\Domain\Events\ArticleUpdated;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Article\Domain\Services\ArticleDomainService;
use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;
use Studiobarg\Article\Domain\ValueObjects\Locale;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Article\Infrastructure\Repositories\ArticleTranslationRepository;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;

final class UpdateArticleHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ArticleRepositoryInterface $repository,
        private readonly EventBusInterface $eventBus,
        private readonly ?ArticleTranslationRepository $translationRepository = null,
        private readonly ?ArticleSlugService $slugService = null,
        private readonly ?ArticleDomainService $domainService = null,
        private readonly ?ArticleCacheManager $cacheManager = null,
        private readonly ?Dispatcher $dispatcher = null,
        private readonly ?ArticleSlugResolverInterface $slugResolver = null,
        private readonly ?\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $tagProvider = null,
    ) {}

    private function getTagProvider(): \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface
    {
        return $this->tagProvider ?? app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
    }

    private function getTranslationRepository(): ArticleTranslationRepository
    {
        return $this->translationRepository ?? app(ArticleTranslationRepository::class);
    }

    private function getSlugService(): ArticleSlugService
    {
        return $this->slugService ?? app(ArticleSlugService::class);
    }

    private function getDomainService(): ArticleDomainService
    {
        return $this->domainService ?? app(ArticleDomainService::class);
    }

    private function getCacheManager(): ArticleCacheManager
    {
        return $this->cacheManager ?? app(ArticleCacheManager::class);
    }

    private function getDispatcher(): Dispatcher
    {
        return $this->dispatcher ?? app(Dispatcher::class);
    }

    private function getSlugResolver(): ArticleSlugResolverInterface
    {
        return $this->slugResolver ?? app(ArticleSlugResolverInterface::class);
    }

    public function handle(CommandInterface $command): mixed
    {
        if (! $command instanceof UpdateArticleCommand) {
            throw new InvalidArgumentException('Expected UpdateArticleCommand');
        }

        return DB::transaction(function () use ($command) {
            $locked = ArticleModel::query()->lockForUpdate()->findOrFail($command->id);
            if ($command->editorId !== null) {
                $actor = \Studiobarg\User\Infrastructure\Persistence\Models\UserModel::query()->findOrFail($command->editorId);
                \Illuminate\Support\Facades\Gate::forUser($actor)->authorize('editContent', $locked);
                if (!in_array($locked->status, ['draft', 'rejected', 'published'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'ابتدا مقاله را به پیش‌نویس بازگردانید.']);
                }
            }
            $history = app(\Studiobarg\Article\Application\Services\ArticleRevisionHistory::class);
            $history->capture($locked, $command->editorId, 'پیش از ویرایش');
            $article = $this->repository->findById((string) $command->id);
            if ($article === null) {
                throw new InvalidArgumentException("Article not found: {$command->id}");
            }

            $wasPublished = $article->isPublished();
            $translations = $command->translations ?? [];

            foreach ($translations as $localeCode => $payload) {
                if (! is_array($payload)) {
                    continue;
                }

                $title = (string) ($payload['title'] ?? '');
                if ($title === '') {
                    continue;
                }

                $locale = new Locale((string) $localeCode);
                $bodyHtml = $payload['body_html'] ?? null;
                $bodyDelta = $this->normalizeDelta($payload['body_delta'] ?? null);
                $excerpt = $payload['excerpt'] ?? null;
                $translationStatus = (string) ($payload['translation_status'] ?? 'ready');
                $translationProvider = (string) ($payload['translation_provider'] ?? 'manual');

                if (!empty($command->seoData[$localeCode]['meta_title'])) {
                    $payload['meta_title'] = $command->seoData[$localeCode]['meta_title'];
                    $translations[$localeCode]['meta_title'] = $command->seoData[$localeCode]['meta_title'];
                }
                if (!empty($command->seoData[$localeCode]['meta_description'])) {
                    $payload['meta_description'] = $command->seoData[$localeCode]['meta_description'];
                    $translations[$localeCode]['meta_description'] = $command->seoData[$localeCode]['meta_description'];
                }

                $existing = $article->getTranslation((string) $locale);

                if ($existing !== null) {
                    $existing->update(
                        title: $title,
                        bodyHtml: $bodyHtml,
                        bodyDelta: $bodyDelta,
                        excerpt: $excerpt,
                        shortDescription: $payload['short_description'] ?? $existing->shortDescription,
                    );
                    if (isset($payload['translation_status'])) {
                        $existing->translationStatus = $translationStatus;
                    }
                    if (isset($payload['translation_provider'])) {
                        $existing->translationProvider = $translationProvider;
                    }
                } else {
                    $article->addTranslation(new ArticleTranslation(
                        articleId: (string) $command->id,
                        locale: $locale,
                        title: $title,
                        bodyHtml: $bodyHtml,
                        bodyDelta: $bodyDelta,
                        excerpt: $excerpt,
                        translationStatus: $translationStatus,
                        translationProvider: $translationProvider,
                    ));
                }

                // Upsert translation model directly to persist delta and metadata
                $this->getTranslationRepository()->upsert((string) $command->id, (string) $localeCode, $payload);
            }

            // Sync tags to entity (null means untouched, array means new tag list including empty)
            if ($command->tags !== null || $command->tagsEn !== null) {
                $faLocale = (!empty($command->translations) && isset($command->translations['fa']))
                    ? 'fa'
                    : ((!empty($command->translations) && is_array($command->translations)) ? (string) array_key_first($command->translations) : 'fa');
                $faTags = $command->tags !== null ? $this->getTagProvider()->resolveTagIds($command->tags, $faLocale) : [];
                $enTags = $command->tagsEn !== null ? $this->getTagProvider()->resolveTagIds($command->tagsEn, 'en') : [];
                $allTags = array_values(array_unique(array_merge($faTags, $enTags)));
                $article->setTags($allTags);

                $articleModel = ArticleModel::find($command->id);
                $articleModel?->tags()->sync($allTags);
            }

            if ($command->isFeatured !== null) {
                $article->setFeatured($command->isFeatured);
            }

            if ($command->category_id !== null) {
                $article->setCategoryId($command->category_id);
            }

            if ($command->status !== null) {
                $article->status = ArticleStatus::fromString($command->status);
            }

            if ($command->priority !== null) {
                $article->setPriority($command->priority);
            }

            $saved = $this->repository->save($article);

            // Synchronize central routing slugs
            if (!empty($translations)) {
                $morphClass = (new ArticleModel())->getMorphClass();
                $this->getSlugService()->syncSlugs((string) $command->id, $translations, $morphClass);
            }

            if (!empty($command->seoData)) {
                ArticleModel::find($command->id)?->saveArticleSeo($command->seoData);
            }

            // Recalculate reading time if body updated
            $defaultLocale = (string) (app()->getLocale() ?: 'fa');
            $updatedBody = $translations[$defaultLocale]['body_html']
                ?? $translations['fa']['body_html']
                ?? null;

            if (!empty($updatedBody)) {
                $readingTime = $this->getDomainService()->calculateReadingTime((string) $updatedBody);
                ArticleModel::query()
                    ->whereKey($command->id)
                    ->update(['reading_time' => $readingTime]);
            }

            if ($command->relatedServiceIds !== null || $command->relatedPortfolioIds !== null) {
                app(ArticleContentLinks::class)->sync((string) $command->id, $command->relatedServiceIds, $command->relatedPortfolioIds);
            }

            if ($command->localizedFaqs !== null) {
                if ($command->editorId === null) {
                    throw new \InvalidArgumentException('FAQ changes require an actor.');
                }
                app(ArticleFaqs::class)->syncLocalizedLocked($locked, $command->localizedFaqs, (string) $command->editorId);
            }

            if ($command->editorId !== null) {
                $locked->refresh()->update(['updated_by' => $command->editorId]);
            }
            $history->capture($locked, $command->editorId, 'ویرایش مقاله');

            // Register post-commit side-effects
            DB::afterCommit(function () use ($command, $translations, $saved, $wasPublished) {
                if ($translations !== []) {
                    $this->eventBus->publish(new ArticleUpdatedIntegrationEvent(
                        articleId: (string) $command->id,
                        authorId: null,
                        categoryId: null,
                        translations: $translations,
                    ));
                }

                $locale = (string) (app()->getLocale() ?: 'fa');
                $currentTranslation = $saved->getTranslation($locale);

                $this->getDispatcher()->dispatch(new ArticleUpdated(
                    articleId: $saved->getId(),
                    title: $currentTranslation ? $currentTranslation->title : '',
                    locale: $locale,
                    updatedAt: $saved->getUpdatedAt(),
                    titleChanged: false,
                    changedFields: array_keys($translations),
                    slug: null,
                ));

                if (!$wasPublished && $saved->isPublished()) {
                    $this->getDispatcher()->dispatch(new ArticlePublished($saved));
                }

                $resolvedSlugs = $this->getSlugResolver()->resolveAllSlugs((string) $command->id);
                $this->getCacheManager()->invalidateArticle((string) $command->id, array_values($resolvedSlugs));
            });

            return $saved;
        });
    }

    private function normalizeDelta(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}
