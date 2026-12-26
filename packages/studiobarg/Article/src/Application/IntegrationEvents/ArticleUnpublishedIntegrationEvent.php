<?php


namespace Studiobarg\Article\Infrastructure\Eventing\IntegrationEvents;

use Eventing\Events\BaseIntegrationEvent;

class ArticleUnpublishedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly int $articleId
    )
    {
        parent::__construct([
            'article_id' => $this->articleId,
        ]);
    }

    public static function eventName(): string
    {
        return 'article.unpublished';
    }
    public static function eventVersion(): int
    {
        return 1;
    }
}
