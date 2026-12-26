<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;

/**
 * User Policy
 *
 * Standalone, config-driven authorization policy for User operations.
 * Works both with and without Studiobarg\RolePermission installed.
 * Fails closed on all exceptions and unauthenticated requests.
 */
class UserPolicy
{
    use HandlesAuthorization;

    public function index(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
            (string) config('user.permissions.view', 'view users'),
        ], 'index');
    }

    public function create(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
        ], 'create');
    }

    public function edit(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
        ], 'edit');
    }

    public function delete(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
        ], 'delete');
    }

    public function manualVerify(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
        ], 'manualVerify');
    }

    public function addRole(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
        ], 'addRole');
    }

    public function removeRole(?Authenticatable $user): bool
    {
        return $this->authorizeAny($user, [
            (string) config('user.permissions.manage', 'manage users'),
        ], 'removeRole');
    }

    public function editProfile(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    /**
     * @param array<int, string> $permissions
     */
    private function authorizeAny(?Authenticatable $user, array $permissions, string $ability): bool
    {
        if (!$user) {
            return false;
        }

        try {
            if ($this->hasAdminPrivileges($user)) {
                return true;
            }

            foreach ($permissions as $permission) {
                if ($this->hasPermission($user, $permission)) {
                    return true;
                }
            }

            return false;
        } catch (\Throwable $e) {
            Log::warning("UserPolicy::{$ability}() authorization exception: " . $e->getMessage());

            return false;
        }
    }

    private function hasAdminPrivileges(Authenticatable $user): bool
    {
        if (!method_exists($user, 'hasRole')) {
            return false;
        }

        $guard = (string) config('user.guard', 'web');
        $adminRoles = array_values(array_unique(array_merge(
            [(string) config('user.super_admin_role', 'super admin')],
            (array) config('user.admin_roles', ['super admin', 'admin'])
        )));

        foreach ($adminRoles as $role) {
            if ($user->hasRole($role, $guard) || $user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    private function hasPermission(Authenticatable $user, string $permission): bool
    {
        if (method_exists($user, 'hasPermissionTo')) {
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Throwable) {
                // Permission may not exist in DB yet; fall through to Gate::can
            }
        }

        if (method_exists($user, 'can')) {
            return (bool) $user->can($permission);
        }

        return false;
    }
}
