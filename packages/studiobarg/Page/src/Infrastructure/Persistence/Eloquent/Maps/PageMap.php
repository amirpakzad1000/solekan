<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Persistence\Eloquent\Maps;

use Studiobarg\Page\Domain\Entities\Page;
use Studiobarg\Page\Domain\ValueObjects\PageSlug;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\PageTranslationModel;

/**
 * Mapper: Page
 *
 * Maps between Domain Page entity and Eloquent Page model.
 */
class PageMap
{
    public static function toDomain(EloquentPage $model): Page
    {
        $slugValue = $model->slug ?: \Illuminate\Support\Str::slug($model->title ?: 'page-' . $model->id);

        $entity = new Page(
            $model->title,
            PageSlug::fromString($slugValue),
            $model->content,
            (string) $model->id,
            $model->template ?? 'default'
        );

        if ($model->created_at) {
            $entity->setTimestamps(
                \DateTimeImmutable::createFromMutable($model->created_at),
                $model->updated_at ? \DateTimeImmutable::createFromMutable($model->updated_at) : null
            );
        }

        return $entity;
    }

    /**
     * Map to domain using translation when present (locale-aware content).
     * Slug and id always come from the page (canonical routing). Title and content from translation when available.
     */
    public static function toDomainWithTranslation(EloquentPage $page, ?PageTranslationModel $translation): Page
    {
        $title = $translation && $translation->title !== null && $translation->title !== ''
            ? $translation->title
            : $page->title;
        $content = $translation && $translation->body_html !== null
            ? $translation->body_html
            : $page->content;

        $slugValue = $page->getSlugForLocale($translation?->locale) ?: \Illuminate\Support\Str::slug($page->title ?: 'page-' . $page->id);

        $entity = new Page(
            $title,
            PageSlug::fromString($slugValue),
            $content,
            (string) $page->id,
            $page->template ?? 'default'
        );

        if ($page->created_at) {
            $entity->setTimestamps(
                \DateTimeImmutable::createFromMutable($page->created_at),
                $page->updated_at ? \DateTimeImmutable::createFromMutable($page->updated_at) : null
            );
        }

        return $entity;
    }

    public static function toModel(Page $entity, ?EloquentPage $model = null): EloquentPage
    {
        $model ??= new EloquentPage();

        $model->fill([
            'title'    => $entity->getTitle(),
            'content'  => $entity->getContent(),
            'template' => $entity->getTemplate(),
        ]);

        if ($entity->getCreatedAt()) {
            $model->created_at = $entity->getCreatedAt();
        }
        if ($entity->getUpdatedAt()) {
            $model->updated_at = $entity->getUpdatedAt();
        }

        return $model;
    }
}
