<?php

declare(strict_types=1);

namespace Studiobarg\Category\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Category\Infrastructure\EloquentCategory;

final class CategoryPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->canManageCategories($user);
    }

    public function view(Authenticatable $user, ?EloquentCategory $category = null): bool
    {
        return $this->canManageCategories($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->canManageCategories($user);
    }

    public function update(Authenticatable $user, ?EloquentCategory $category = null): bool
    {
        return $this->canManageCategories($user);
    }

    public function delete(Authenticatable $user, ?EloquentCategory $category = null): bool
    {
        return $this->canManageCategories($user);
    }

    private function canManageCategories(Authenticatable $user): bool
    {
        $permissions = (array) config('category.permissions.manage', [
            'manage categories',
            'manage-categories',
            'manage content',
        ]);

        if (! method_exists($user, 'hasPermissionTo')) {
            return Gate::forUser($user)->any($permissions);
        }

        foreach ($permissions as $permission) {
            if (! is_string($permission) || $permission === '') {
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
