<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final class TagPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->canManageTags($user);
    }

    public function view(Authenticatable $user, ?TagModel $tag = null): bool
    {
        return $this->canManageTags($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->canManageTags($user);
    }

    public function update(Authenticatable $user, ?TagModel $tag = null): bool
    {
        return $this->canManageTags($user);
    }

    public function delete(Authenticatable $user, ?TagModel $tag = null): bool
    {
        return $this->canManageTags($user);
    }

    private function canManageTags(Authenticatable $user): bool
    {
        $permissions = (array) config('tag.permissions.manage', ['manage tags', 'manage content', 'manage articles']);

        if (!method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (!is_string($permission) || $permission === '') {
                continue;
            }

            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when permission does not exist or guard mismatches
            }
        }

        return false;
    }
}
