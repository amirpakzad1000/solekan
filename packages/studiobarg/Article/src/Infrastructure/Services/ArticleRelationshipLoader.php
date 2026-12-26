<?php

namespace Studiobarg\Article\Infrastructure\Services;

use Studiobarg\Article\Application\Services\RelationshipLoaderInterface;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

class ArticleRelationshipLoader implements RelationshipLoaderInterface
{
    public function loadRelationships(array $articleIds): array
    {
        if (empty($articleIds)) {
            return [];
        }

        $query = ArticleModel::whereIn('id', $articleIds);
        
        $with = [];
        if (class_exists(\Studiobarg\Category\Infrastructure\EloquentCategory::class)) {
            $with[] = 'category';
        }
        if (class_exists(\Studiobarg\User\Infrastructure\Persistence\Models\UserModel::class) ||
            class_exists(\App\Models\User::class)) {
            $with[] = 'author';
        }
        
        if (!empty($with)) {
            $query->with($with);
        }
        
        return $query->get()->keyBy('id')->toArray();
    }

    public function getRelationshipsForArticle(string $articleId): ?array
    {
        $results = $this->loadRelationships([$articleId]);
        return $results[$articleId] ?? null;
    }
}
