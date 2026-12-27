<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

/**
 * Fail-closed authorization policy for SEO Monitor admin endpoints.
 */
final class SeoMonitorPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->canManageSeoMonitor($user);
    }

    public function view(Authenticatable $user, ?EloquentAlert $alert = null): bool
    {
        return $this->canManageSeoMonitor($user);
    }

    public function runScan(Authenticatable $user): bool
    {
        return $this->canManageSeoMonitor($user);
    }

    public function clearCache(Authenticatable $user): bool
    {
        return $this->canManageSeoMonitor($user);
    }

    private function canManageSeoMonitor(Authenticatable $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        $permissions = (array) config('seo-monitor.permissions.manage', [
            'manage-seo-monitor',
            'manage seo',
            'manage_seo',
        ]);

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

    private function isSuperAdmin(Authenticatable $user): bool
    {
        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        $roles = array_unique(array_filter(array_merge(
            (array) config('seo-monitor.super_admin_roles', ['super admin', 'super-admin']),
            [(string) config('role-permission.super_admin_role', '')]
        ), static fn (mixed $role): bool => is_string($role) && $role !== ''));

        foreach ($roles as $role) {
            try {
                if ($user->hasRole($role)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when role does not exist or guard mismatches
            }
        }

        return false;
    }
}
