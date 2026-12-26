<?php


namespace Studiobarg\Article\Infrastructure\Eventing\IntegrationEvents;


use Eventing\Events\BaseIntegrationEvent;

final class ArticleTagsSyncedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly int   $articleId,
        public readonly array $tags // array of ['id','name','slug','url']
    ) {
        parent::__construct([
            'article_id' => $this->articleId,
            'tags'       => $this->tags,
        ]);
    }

    public static function eventName(): string
    {
        return 'article.tags_synced';
    }

    public static function eventVersion(): int
    {
        return 1;
    }
}

