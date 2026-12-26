<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Studiobarg\Article\Domain\Contracts\ArticleAuthorProviderInterface;

final class EloquentArticleAuthorProvider implements ArticleAuthorProviderInterface
{
    private function getUserModelClass(): ?string
    {
        $class = config('auth.providers.users.model', 'Studiobarg\User\Infrastructure\Persistence\Models\UserModel');
        if (class_exists($class)) {
            return $class;
        }

        if (class_exists('Studiobarg\User\Infrastructure\Persistence\Models\UserModel')) {
            return 'Studiobarg\User\Infrastructure\Persistence\Models\UserModel';
        }

        if (class_exists('App\Models\User')) {
            return 'App\Models\User';
        }

        return null;
    }

    public function findAuthor(string|int $authorId): ?object
    {
        $class = $this->getUserModelClass();
        if ($class === null) {
            return null;
        }

        return $class::find($authorId);
    }

    public function getAuthorsForSelect(): array
    {
        $class = $this->getUserModelClass();
        if ($class === null) {
            return [];
        }

        try {
            return $class::query()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
