<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Studiobarg\Portfolio\Infrastructure\Sidebar\PortfolioSidebarMenuProvider;

/**
 * Portfolio authorization policy.
 *
 * Uses the PERMISSION_MANAGE_PORTFOLIOS constant from PortfolioSidebarMenuProvider
 * to ensure consistent permission naming across the module.
 */
class PortfolioPolicy
{
    use HandlesAuthorization;

    public function viewAny($user): bool
    {
        return $this->canManagePortfolios($user);
    }

    public function view($user, $portfolio): bool
    {
        return $this->canManagePortfolios($user);
    }

    public function create($user): bool
    {
        return $this->canManagePortfolios($user);
    }

    public function update($user, $portfolio): bool
    {
        return $this->canManagePortfolios($user);
    }

    public function delete($user, $portfolio): bool
    {
        return $this->canManagePortfolios($user);
    }

    public function restore($user, $portfolio): bool
    {
        return $this->canManagePortfolios($user);
    }

    public function forceDelete($user, $portfolio): bool
    {
        return $this->canManagePortfolios($user);
    }

    private function canManagePortfolios($user): bool
    {
        if (! is_object($user) || ! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        foreach ([PortfolioSidebarMenuProvider::PERMISSION_MANAGE_PORTFOLIOS, 'manage-portfolios', 'manage content'] as $permission) {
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
