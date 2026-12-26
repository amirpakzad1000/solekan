<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\DTO\CreateArticleDTO;
use Studiobarg\Article\Application\IntegrationEvents\ArticleCreatedIntegrationEvent;
use Studiobarg\Article\Application\IntegrationEvents\ArticleMediaUpdatedIntegrationEvent;
use Studiobarg\Article\Application\Services\ArticleApplicationService;
use Studiobarg\Article\Application\Services\ArticleSlugService;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface;
use Studiobarg\Article\Domain\Events\ArticleCreated;
use Studiobarg\Article\Domain\Events\ArticlePublished;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Article\Domain\Services\ArticleDomainService;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Services\ArticleContentLinks;
use Studiobarg\Article\Infrastructure\Models\Tag;
use Studiobarg\Article\Infrastructure\Repositories\ArticleTranslationRepository;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;

final class CreateArticleHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ?ArticleApplicationService $applicationService = null,
        private readonly ?Dispatcher $dispatcher = null,
        private readonly ?EventBusInterface $eventBus = null,
        private readonly ?ArticleRepositoryInterface $repository = null,
        private readonly ?ArticleTranslationRepository $translationRepository = null,
        private readonly ?ArticleSlugService $slugService = null,
        private readonly ?ArticleDomainService $domainService = null,
        private readonly ?ArticleCacheManager $cacheManager = null,
        private readonly ?ArticleSlugResolverInterface $slugResolver = null,
        private readonly ?\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $tagProvider = null,
    ) {
    }

    private function getRepository(): ArticleRepositoryInterface
    {
        return $this->repository ?? app(ArticleRepositoryInterface::class);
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

    private function getEventBus(): EventBusInterface
    {
        return $this->eventBus ?? app(EventBusInterface::class);
    }

    private function getSlugResolver(): ArticleSlugResolverInterface
    {
        return $this->slugResolver ?? app(ArticleSlugResolverInterface::class);
    }

    private function getTagProvider(): \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface
    {
        return $this->tagProvider ?? app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
    }

    public function handle(CommandInterface $command): mixed
    {
        /** @var CreateArticleCommand $command */
        $bodyDelta = is_string($command->bodyDelta)
            ? (json_decode($command->bodyDelta, true) ?: null)
            : $command->bodyDelta;
        $bodyDeltaEn = is_string($command->bodyDeltaEn)
            ? (json_decode($command->bodyDeltaEn, true) ?: null)
            : $command->bodyDeltaEn;

        $dto = new CreateArticleDTO(
            title: $command->title,
            body: $command->body,
            bodyDelta: $bodyDelta,
            slug: $command->slug,
            excerpt: $command->excerpt,
            titleEn: $command->titleEn,
            slugEn: $command->slugEn,
            excerptEn: $command->excerptEn,
            bodyDeltaEn: $bodyDeltaEn,
            bodyHtmlEn: $command->bodyHtmlEn,
            status: $command->status,
            categoryId: $command->categoryId,
            publishedAt: $command->publishedAt,
            scheduledAt: $command->scheduledAt,
            isFeatured: $command->isFeatured,
            authorId: $command->authorId,
            tags: $command->tags,
        );

        $dtoTranslations = $dto->translations();
        $translations    = $dtoTranslations;

        if (is_array($command->translations)) {
            foreach ($command->translations as $locale => $fields) {
                if (!is_string($locale) || !is_array($fields)) {
                    continue;
                }

                $nonEmptyFields = array_filter(
                    $fields,
                    static fn ($value) => $value !== null && $value !== '' && $value !== []
                );

                $merged = array_merge($dtoTranslations[$locale] ?? [], $nonEmptyFields);
                if ($merged !== []) {
                    $translations[$locale] = $merged;
                }
            }
        }

        // 1. Wrap the entire creation pipeline in an atomic DB transaction
        return DB::transaction(function () use ($command, $dto, $translations) {
            $articleModel = new ArticleModel([
                'author_id'    => $command->authorId,
                'category_id'  => $command->categoryId,
                'status'       => $command->status,
                'published_at' => $command->publishedAt ?? ($command->status === 'published' ? now() : null),
                'scheduled_at' => $command->status === 'scheduled' ? $command->scheduledAt : null,
                'is_featured'  => $command->isFeatured,
                'priority'     => $command->priority ?? 0,
            ]);
            $articleModel->save();

            $articleId = (string) $articleModel->id;

            // 2. Persist translations atomically
            foreach ($translations as $locale => $fields) {
                if (!is_string($locale) || !is_array($fields)) {
                    continue;
                }
                $this->getTranslationRepository()->upsert($articleId, $locale, $fields);
            }

            // 3. Process and sync tags atomically
            $faLocale = (!empty($command->translations) && isset($command->translations['fa']))
                ? 'fa'
                : ((!empty($command->translations) && is_array($command->translations)) ? (string) array_key_first($command->translations) : 'fa');
            $faTags = !empty($command->tags) ? $this->getTagProvider()->resolveTagIds($command->tags, $faLocale) : [];
            $enTags = !empty($command->tagsEn) ? $this->getTagProvider()->resolveTagIds($command->tagsEn, 'en') : [];
            $allTags = array_values(array_unique(array_merge($faTags, $enTags)));
            if (!empty($allTags)) {
                $articleModel->tags()->sync($allTags);
            }

            // 4. Calculate reading time for default locale and store on model
            $defaultLocale = (string) (app()->getLocale() ?: 'fa');
            $bodyContent = $translations[$defaultLocale]['body_html']
                ?? $translations['fa']['body_html']
                ?? $command->body;

            if (!empty($bodyContent)) {
                $readingTime = $this->getDomainService()->calculateReadingTime((string) $bodyContent);
                $articleModel->reading_time = $readingTime;
                $articleModel->save();
            }

            // 5. Synchronize central routing slugs atomically
            $this->getSlugService()->syncSlugs($articleId, $translations, $articleModel->getMorphClass());
            if (!empty($command->seoData)) {
                $articleModel->saveArticleSeo($command->seoData);
            }

            if ($command->relatedServiceIds !== null || $command->relatedPortfolioIds !== null) {
                app(ArticleContentLinks::class)->sync($articleId, $command->relatedServiceIds, $command->relatedPortfolioIds);
            }

            if ($command->localizedFaqs !== null) {
                if ($command->authorId === null) {
                    throw new \InvalidArgumentException('FAQ changes require an actor.');
                }
                app(ArticleFaqs::class)->syncLocalizedLocked($articleModel, $command->localizedFaqs, (string) $command->authorId);
            }

            app(\Studiobarg\Article\Application\Services\ArticleRevisionHistory::class)
                ->capture($articleModel, $command->authorId, 'ایجاد مقاله');

            // 6. Register post-commit side-effects (Integration events, Domain events, Cache invalidation)
            DB::afterCommit(function () use ($articleModel, $articleId, $command, $translations) {
                $this->getEventBus()->publish(new ArticleCreatedIntegrationEvent(
                    articleId: $articleId,
                    authorId: (string) ($command->authorId ?? ''),
                    categoryId: (string) ($command->categoryId ?? ''),
                    translations: $translations,
                    createdAt: $articleModel->created_at?->format(DATE_ATOM) ?? now()->format(DATE_ATOM),
                ));

                $thumbnail = $command->thumbnail ?? null;
                $banner    = $command->banner ?? null;
                $gallery   = $command->gallery ?? null;

                if ($thumbnail !== null || $banner !== null || !empty($gallery)) {
                    $this->getEventBus()->publish(new ArticleMediaUpdatedIntegrationEvent(
                        articleId: $articleId,
                        thumbnail: $thumbnail,
                        banner: $banner,
                        gallery: $gallery,
                    ));
                }

                $this->getDispatcher()->dispatch(new ArticleCreated(
                    articleId: $articleId,
                    title: $command->title,
                    locale: 'fa',
                    createdAt: $articleModel->created_at ?? now(),
                    slug: $command->slug,
                    authorId: $command->authorId,
                ));

                if ($articleModel->status === 'published' || $articleModel->status === 1) {
                    $domainArticle = $this->getRepository()->findById($articleId);
                    if ($domainArticle) {
                        $this->getDispatcher()->dispatch(new ArticlePublished($domainArticle));
                    }
                }

                $resolvedSlugs = $this->getSlugResolver()->resolveAllSlugs($articleId);
                $this->getCacheManager()->invalidateArticle($articleId, array_values($resolvedSlugs));
            });

            $savedArticle = $this->getRepository()->findById($articleId);
            return $savedArticle !== null
                ? ArticleDTO::fromEntity($savedArticle)
                : ArticleDTO::fromModel($articleModel);
        });
    }

    private function resolveTagId(string $tagValue): string
    {
        $locale = (string) (app()->getLocale() ?: 'fa');
        return $this->getTagProvider()->resolveTagId($tagValue, $locale);
    }
}
