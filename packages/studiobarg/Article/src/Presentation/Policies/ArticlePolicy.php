<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Policies;

use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

class ArticlePolicy
{
    public const PERMISSION_MANAGE_ARTICLES = 'manage articles';
    public const PERMISSION_MANAGE_CONTENT = 'manage content';
    public const PERMISSION_MANAGE_OWN_POST = 'manage own post';

    public function viewAny(UserModel $user): bool
    {
        return $this->canManageArticles($user) || $this->canManageOwnArticles($user);
    }

    /** Separate global access from the owner's viewAny permission. */
    public function viewAll(UserModel $user): bool
    {
        return $this->canManageArticles($user);
    }

    public function view(UserModel $user, ArticleModel $article): bool
    {
        return $this->canManageArticles($user)
            || ($this->canManageOwnArticles($user) && $this->isArticleOwner($user, $article));
    }

    public function create(UserModel $user): bool
    {
        return $this->canManageArticles($user) || $this->canManageOwnArticles($user);
    }

    public function update(UserModel $user, ArticleModel $article): bool
    {
        return $this->canManageArticles($user)
            || ($this->canManageOwnArticles($user) && $this->isArticleOwner($user, $article));
    }

    public function editContent(UserModel $user, ArticleModel $article): bool
    {
        if (in_array($article->status, ['draft', 'rejected'], true)) {
            return $this->update($user, $article);
        }

        return $article->status === 'published' && $this->canManageArticles($user);
    }

    public function delete(UserModel $user, ArticleModel $article): bool
    {
        return $this->canManageArticles($user)
            || ($this->canManageOwnArticles($user) && $this->isArticleOwner($user, $article));
    }

    public function restore(UserModel $user, ?ArticleModel $article = null): bool
    {
        return $this->canManageArticles($user);
    }

    public function forceDelete(UserModel $user, ?ArticleModel $article = null): bool
    {
        return $this->canManageArticles($user);
    }

    public function publish(UserModel $user, ArticleModel $article): bool
    {
        return $this->canManageArticles($user);
    }

    public function unpublish(UserModel $user, ArticleModel $article): bool
    {
        return $this->canManageArticles($user)
            || ($this->canManageOwnArticles($user) && $this->isArticleOwner($user, $article));
    }

    private function canManageArticles(UserModel $user): bool
    {
        $permissions = (array) config('article.permissions.manage', [
            self::PERMISSION_MANAGE_ARTICLES,
            self::PERMISSION_MANAGE_CONTENT,
        ]);

        return $this->hasAnyPermission($user, $permissions);
    }

    private function canManageOwnArticles(UserModel $user): bool
    {
        $permissions = (array) config('article.permissions.own', [
            self::PERMISSION_MANAGE_OWN_POST,
        ]);

        return $this->hasAnyPermission($user, $permissions);
    }

    private function isArticleOwner(UserModel $user, ArticleModel $article): bool
    {
        return (string) $article->author_id !== '' && (string) $article->author_id === (string) $user->getAuthIdentifier();
    }

    /**
     * @param array<int, string> $permissions
     */
    private function hasAnyPermission(UserModel $user, array $permissions): bool
    {
        try {
            foreach ($permissions as $permission) {
                if (is_string($permission) && $permission !== '' && $user->hasPermissionTo($permission)) {
                    return true;
                }
            }

            return false;
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }
}
