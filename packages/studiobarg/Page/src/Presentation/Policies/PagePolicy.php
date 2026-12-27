<?php

declare(strict_types=1);

namespace Studiobarg\Page\Presentation\Policies;

use Studiobarg\Page\Domain\Entities\Page;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Illuminate\Foundation\Auth\User;

class PagePolicy
{
    /**
     * Determine if the user can manage pages.
     */
    private function manage(User $user): bool
    {
        foreach (['manage pages', 'manage-pages', 'manage content'] as $permission) {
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

    /**
     * Determine if the user can view any pages.
     */
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine if the user can view the page.
     * For admin routes, requires authentication and permission.
     * For frontend routes, pages are public.
     */
    public function view(?User $user, EloquentPage|Page $page): bool
    {
        // If user is authenticated, check admin permissions
        if ($user !== null) {
            return $this->manage($user);
        }
        
        // Frontend pages are public - allow access without authentication
        return true;
    }

    /**
     * Determine if the user can create pages.
     */
    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine if the user can update the page.
     */
    public function update(User $user, EloquentPage|Page $page): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine if the user can delete the page.
     */
    public function delete(User $user, EloquentPage|Page $page): bool
    {
        return $this->manage($user);
    }
}

