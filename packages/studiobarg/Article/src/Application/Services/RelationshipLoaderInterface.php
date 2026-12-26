<?php

namespace Studiobarg\Article\Application\Services;

interface RelationshipLoaderInterface
{
    public function loadRelationships(array $articleIds): array;

    public function getRelationshipsForArticle(string $articleId): ?array;
}
