<?php

namespace Studiobarg\Article\Infrastructure\Persistence\Mappers;

use Studiobarg\Article\Domain\Collections\ArticleCollection;
use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Domain\Entities\ArticleTranslation;
use Studiobarg\Article\Domain\ValueObjects\ArticleStatus;
use Studiobarg\Article\Domain\ValueObjects\Locale;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;

class ArticleMapper
{
    /**
     * @throws \Exception
     */
    public static function toDomain(ArticleModel $model): Article
    {
        $article = new Article(
            id: $model->id,
            status: ArticleStatus::fromString($model->status),
            authorId: $model->author_id,
            categoryId: $model->category_id,
            categories: $model->categories ?? [],
            tags: $model->tags()->pluck('id')->toArray(),
            readingTime: $model->reading_time,
            views: $model->views,
            isFeatured: $model->is_featured,
            priority: $model->priority,
            internalNote: $model->internal_note,
            updatedBy: $model->updated_by,
            approvedBy: $model->approved_by,
            approvedAt: $model->approved_at ? new \DateTimeImmutable($model->approved_at) : null,
            publishedAt: $model->published_at ? new \DateTimeImmutable($model->published_at) : null,
            scheduledAt: $model->scheduled_at ? new \DateTimeImmutable($model->scheduled_at) : null,
            createdAt: new \DateTimeImmutable($model->created_at),
            updatedAt: new \DateTimeImmutable($model->updated_at)
        );

        foreach ($model->translations as $translationModel) {
            $article->addTranslation(self::translationToDomain($translationModel));
        }

        return $article;
    }

    public static function translationToDomain(ArticleTranslationModel $model): ArticleTranslation
    {
        return new ArticleTranslation(
            articleId:           $model->article_id,
            locale:              new Locale($model->locale),
            title:               $model->title,
            bodyHtml:            $model->body_html,
            bodyDelta:           $model->body_delta,
            excerpt:             $model->excerpt,
            shortDescription:    $model->short_description,
            translationStatus:   $model->translation_status ?? 'ready',
            translationProvider: $model->translation_provider ?? 'manual',
        );
    }

    public static function toModel(Article $entity): ArticleModel
    {
        $model = ArticleModel::findOrNew($entity->id);
        $model->id = $entity->id;
        $model->author_id = $entity->authorId;
        $model->category_id = $entity->categoryId;
        // NOTE: $entity->categories is an in-memory collection used for domain
        // aggregation only. There is no 'categories' column on the articles table;
        // category association is stored via category_id (single) or the pivot
        // table. Never write this field to the model.
        $model->status = $entity->status->value;
        $model->published_at = $entity->publishedAt?->format('Y-m-d H:i:s');
        $model->scheduled_at = $entity->scheduledAt?->format('Y-m-d H:i:s');
        $model->is_featured = $entity->isFeatured();
        $model->priority = $entity->getPriority();
        $model->views = $entity->getViews();
        $model->reading_time = $entity->getReadingTime();
        $model->internal_note = $entity->getInternalNote();
        $model->updated_by = $entity->getUpdatedBy();
        $model->approved_by = $entity->getApprovedBy();
        $model->approved_at = $entity->getApprovedAt()?->format('Y-m-d H:i:s');

        return $model;
    }

    public static function syncTranslations(ArticleModel $model, Article $entity): void
    {
        foreach ($entity->getTranslations() as $translation) {
            $model->translations()->updateOrCreate(
                [
                    'article_id' => $entity->id,
                    'locale'     => $translation->locale->value,
                ],
                [
                    'title'               => $translation->title,
                    'body_html'           => $translation->bodyHtml,
                    'body_delta'          => $translation->bodyDelta,
                    'excerpt'             => $translation->excerpt,
                    'short_description'   => $translation->shortDescription,
                    'translation_status'  => $translation->translationStatus,
                    'translation_provider'=> $translation->translationProvider,
                ]
            );
        }
    }

    /**
     * @param iterable<ArticleModel> $models
     */
    public static function toCollection(iterable $models): ArticleCollection
    {
        $items = [];
        foreach ($models as $model) {
            $items[] = self::toDomain($model);
        }

        return new ArticleCollection($items);
    }
}
